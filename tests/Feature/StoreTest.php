<?php

namespace Tests\Feature;

use App\Models\Order;
use App\ResellersPanel\Api;
use App\ResellersPanel\ApiException;
use App\ResellersPanel\DemoApi;
use App\Store\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    private const CUSTOMER = [
        'username' => 'adaokafor', 'firstname' => 'Ada', 'lastname' => 'Okafor', 'email' => 'ada@example.com',
        'phone' => '+2342015550100', 'address1' => '1 Example Road', 'city' => 'Lagos', 'state' => 'Lagos', 'zip' => '100001', 'country' => 'NG',
    ];

    /** Records order parameters; optionally fails the order with an API error. */
    private function spyApi(?ApiException $fail = null, string $redirect = 'https://pay.example.com/start'): object
    {
        $spy = new class($fail, $redirect) implements Api
        {
            public ?array $order = null;

            public function __construct(private ?ApiException $fail, private string $redirect) {}

            public function many(array $commands): array
            {
                return (new DemoApi)->many($commands);
            }

            public function command(string $section, string $command, array $parameters = []): array
            {
                if ($section !== 'order') {
                    return (new DemoApi)->command($section, $command, $parameters);
                }
                $this->order = $parameters;
                if ($this->fail) {
                    throw $this->fail;
                }

                return ['error_code' => 0, 'temporary_id' => 77, 'redirect_url' => $this->redirect, 'method' => 'POST',
                    'parameters' => [['key' => 'token', 'value' => '"><script>x']]];
            }
        };
        $this->app->instance(Api::class, $spy);

        return $spy;
    }

    private function addDomain(string $sld = 'mybiz', string $tld = 'com', string $type = 'register')
    {
        return $this->post('/basket/domains', compact('sld', 'tld', 'type'));
    }

    private function pay(array $customer = [])
    {
        $this->post('/checkout', $customer + self::CUSTOMER)->assertSessionHasNoErrors()->assertRedirect('/checkout/review');

        return $this->post('/checkout/pay', ['terms' => 1]);
    }

    public function test_public_pages_load(): void
    {
        $this->get('/')->assertOk()->assertSee('Business')->assertSee('$8.75')->assertDontSee('Regular')->assertSee('VPS')->assertDontSee('Domain Manager');
        $this->get('/domains')->assertOk()->assertSee('.co.uk');
        $this->get('/domains?domain=https://www.MyBiz.com/page')->assertOk()->assertSee('mybiz.com')->assertSee('Add to cart');
        $this->get('/domains?domain=taken.com')->assertSee('I own this, transfer it');
        $this->get('/domains?domain=bad_name!')->assertSee('Use only letters');
        $this->get('/domains?domain[]=x')->assertOk();
        $this->post('/basket/host', ['host' => ['x']])->assertSessionHasErrors('host');
        $this->post('/checkout/return/unknown')->assertNotFound();
        $this->get('/legal/terms-of-service')->assertOk();
        $this->get('/legal/nope')->assertNotFound();
        $this->get('/basket')->assertSee('Your cart is empty');
    }

    public function test_home_page_survives_an_api_outage(): void
    {
        $down = $this->createStub(Api::class);
        $down->method('many')->willThrowException(new ApiException('down'));
        $down->method('command')->willThrowException(new ApiException('down'));
        $this->app->instance(Api::class, $down);

        $this->get('/')->assertOk()->assertSee('be shown right now', false);
        $this->get('/domains')->assertStatus(503)->assertSee('Your cart is safe');
    }

    public function test_only_one_domain_gets_the_price_with_hosting(): void
    {
        $this->post('/basket/plan', ['plan' => 1, 'period' => 12]);
        $this->addDomain('one');
        $this->addDomain('two');

        // $20 with hosting + $30 regular
        $this->get('/basket')->assertSee('$50.00');
        $this->delete('/basket/plan');
        $this->get('/basket')->assertSee('$60.00');
    }

    public function test_checkout_needs_a_domain_and_a_transfer_code(): void
    {
        $this->post('/basket/plan', ['plan' => 1, 'period' => 12]);
        $this->get('/checkout')->assertRedirect('/basket')->assertSessionHas('error', 'Choose a domain for your hosting plan.');

        $this->addDomain('taken', 'com', 'transfer');
        $this->get('/checkout')->assertSessionHas('error', 'Enter the transfer code for taken.com.');

        $this->patch('/basket/domains/taken.com', ['years' => 1, 'epp' => 'ABC']);
        $this->get('/checkout')->assertOk()->assertSee('Sample Provider Ltd.');
    }

    public function test_order_is_sent_with_the_right_parameters(): void
    {
        $api = $this->spyApi();
        $this->post('/basket/plan', ['plan' => 2, 'period' => 12]);
        $this->addDomain('mybiz', 'co');
        $this->addDomain('mybiz', 'com');
        $this->patch('/basket/domains/mybiz.com', ['years' => 2, 'id_protect' => 1]);

        $this->pay()->assertOk()->assertSee('https://pay.example.com/start')->assertDontSee('"><script>x', false);

        $o = $api->order;
        $this->assertSame([2, 12, '2co', 'USD', 'price', 1], [$o['plan'], $o['period'], $o['payment_method'], $o['currency'], $o['price_type'], $o['TEST_MODE']]);
        $this->assertSame('com', $o['domains'][0]['tld'], 'the discounted domain goes first');
        $this->assertSame([2, 1], [$o['domains'][0]['period'], $o['domains'][0]['id_protect']]);
        $this->assertArrayNotHasKey('adminfirstname', $o['domains'][0]['contacts']);
        $this->assertSame('Ada', $o['domains'][1]['contacts']['adminfirstname']);
        $this->assertArrayNotHasKey('registrantorganizationname', $o['domains'][0]['contacts']);

        $order = Order::sole();
        $this->assertSame(['submitted', '77'], [$order->status, $order->temporary_id]);
        $this->assertStringEndsWith("/checkout/return/{$order->uuid}", $o['return_url']);
    }

    public function test_domain_only_and_existing_domain_orders(): void
    {
        $api = $this->spyApi();
        $this->addDomain();
        $this->pay(customer: ['company_name' => 'Ada Ltd', 'company_owns_domains' => 1])->assertOk();
        $this->assertSame(42211, $api->order['plan']);
        $this->assertSame(1, $api->order['domains'][0]['contacts']['registrantorganizationname_acknowledged']);

        $this->delete('/basket/domains/mybiz.com');
        $this->post('/basket/plan', ['plan' => 1, 'period' => 12]);
        $this->post('/basket/host', ['host' => 'https://www.Mine.org']);
        $this->pay()->assertOk();
        $this->assertSame([['type' => 'host', 'domain' => 'mine.org']], $api->order['domains']);
    }

    public function test_live_hosting_orders_start_as_a_free_trial(): void
    {
        config(['resellerspanel.test_mode' => false]);
        $api = $this->spyApi(redirect: '');
        $this->post('/basket/plan', ['plan' => 1, 'period' => 12]);
        $this->post('/basket/host', ['host' => 'mine.org']);
        $this->post('/checkout', self::CUSTOMER);
        $this->get('/checkout/review')->assertSee('Start free trial')->assertSee('$105.00')->assertSee("You don't pay anything today", false);

        // The payment method is never taken from the browser.
        $this->post('/checkout/pay', ['payment_method' => 'Wallet', 'terms' => 1])->assertOk()->assertSee('/checkout/return/'.Order::sole()->uuid);
        $this->assertSame('Trial', $api->order['payment_method']);
        $this->assertArrayNotHasKey('TEST_MODE', $api->order);
    }

    public function test_domains_are_due_now_and_hosting_after_the_trial(): void
    {
        $this->post('/basket/plan', ['plan' => 1, 'period' => 12]);
        $this->addDomain();
        $this->get('/basket')->assertSeeInOrder(['Due today', '$20.00', 'free trial', '$105.00']);
        $this->delete('/basket/plan');
        $this->get('/basket')->assertSee('$30.00')->assertDontSee('free trial');
    }

    public function test_registry_questions_are_required_and_checked(): void
    {
        $api = $this->spyApi();
        $this->addDomain('mybiz', 'us');
        $this->post('/checkout', self::CUSTOMER)->assertSessionHasErrors('extra.0.us_purpose');
        $this->post('/checkout', self::CUSTOMER + ['extra' => [['us_purpose' => 'nope']]])->assertSessionHasErrors('extra.0.us_purpose');
        $this->pay(customer: ['extra' => [['us_purpose' => 'P1', 'other' => 'x']]])->assertOk();
        $this->assertSame(['us_purpose' => 'P1'], $api->order['domains'][0]['extra_attributes']);
    }

    public function test_a_refused_order_keeps_the_basket_and_explains_why(): void
    {
        $this->spyApi(new ApiException('Plan disabled', 38));
        $this->addDomain();
        $this->pay()->assertRedirect('/checkout/review')->assertSessionHas('error', 'We could not place your order. You have not been charged. Try again in a few minutes.');
        $this->assertSame(38, Order::sole()->error_code);
        $this->get('/basket')->assertSee('mybiz.com');
    }

    public function test_payment_page_can_send_customers_back_by_post(): void
    {
        $this->spyApi();
        $this->addDomain();
        $this->pay();
        $order = Order::sole();

        $back = $this->post("/checkout/cancel/{$order->uuid}")->assertRedirect('/checkout/cancelled');
        $this->assertEmpty($back->headers->getCookies());
        $this->assertSame('cancelled', $order->fresh()->status);

        $this->post("/checkout/return/{$order->uuid}")->assertRedirect("/checkout/thanks/{$order->uuid}");
        $this->assertSame('returned', $order->fresh()->status);
        $this->get("/checkout/thanks/{$order->uuid}")->assertOk()->assertSee('test order');
        $this->get('/basket')->assertSee('Your cart is empty');
    }

    public function test_searching_does_not_use_up_the_payment_limit(): void
    {
        $this->spyApi();
        foreach (range(1, 10) as $i) {
            $this->get("/domains?domain=name$i.com")->assertOk();
        }
        $this->addDomain();
        $this->pay()->assertOk();
    }

    public function test_server_pages_list_what_can_be_ordered(): void
    {
        $this->get('/')->assertSee('/servers/vps')->assertSee('$14.50')->assertDontSee('duoservers.com/vps-servers');
        $this->get('/servers/semi-dedicated')->assertOk()->assertSee('Semi Pro')->assertSee('Try 30 days free');
        $this->get('/servers/vps')->assertOk()->assertSeeInOrder(['KVM 4', '2 cores', 'OVZC'])->assertSee('4 TB');
        // Xeon Scalable 6c has no stock.
        $this->get('/servers/dedicated')->assertOk()->assertSee('Xeon E3 v5')->assertSee('$229.50')->assertDontSee('Xeon Scalable 6c');
        $this->get('/servers/other')->assertNotFound();
    }

    public function test_a_vps_order_sends_its_settings_and_never_stores_the_password(): void
    {
        config(['resellerspanel.test_mode' => false]);
        $api = $this->spyApi();
        $this->post('/basket/plan', ['type' => 'kvm', 'plan' => 59974, 'period' => 1]);
        $this->get('/basket')->assertSee('Set up your server')->assertSee('Hepsia: free');
        $this->get('/checkout')->assertRedirect('/basket')->assertSessionHas('error', 'Name your server to continue.');

        $choices = ['os' => 'linux_almalinux_9_ext4_edition', 'panel' => 37082, 'hostname' => 'Server.MyBiz.com', 'extras' => ['39126']];
        $this->post('/basket/server', ['hostname' => 'server'] + $choices)->assertSessionHasErrors('hostname');
        $this->post('/basket/server', ['extras' => ['38947']] + $choices)->assertSessionHasErrors('extras.0');
        $this->post('/basket/server', $choices)->assertSessionHasNoErrors();
        // $14.50 + $24.50 cPanel + $62 once
        $this->get('/basket')->assertSee('$101.00');

        // KVM is not offered in Finland.
        $this->post('/checkout', ['datacenter' => 'ficolo'] + self::CUSTOMER)->assertSessionHasErrors('datacenter');
        $this->post('/checkout', ['datacenter' => 'colohouse'] + self::CUSTOMER)->assertRedirect('/checkout/review');
        $this->get('/checkout/review')->assertSee('/legal/vps-terms')->assertSee('server.mybiz.com');
        $this->post('/checkout/pay', ['terms' => 1])->assertSessionHasErrors('rootpass');
        $this->post('/checkout/pay', ['rootpass' => 'weakpass12'])->assertSessionHasErrors('rootpass');
        $this->assertStringNotContainsString('weakpass12', json_encode(session()->all()));
        $this->post('/checkout/pay', ['terms' => 1, 'rootpass' => 'Str0ng-Pass_1'])->assertOk();

        $this->assertSame(['os' => 'linux_almalinux_9_ext4_edition', 'hostname' => 'server.mybiz.com', 'rootpass' => 'Str0ng-Pass_1'], $api->order['vps']);
        $this->assertSame(['panel' => 37082, 39126 => 1], $api->order['upgrades']);
        $this->assertSame([59974, 1, 'colohouse', 'Trial', []], [$api->order['plan'], $api->order['period'], $api->order['datacenter'], $api->order['payment_method'], $api->order['domains']]);
        $this->assertStringNotContainsString('Str0ng', json_encode([session()->all(), Order::sole()->getAttributes()]));
    }

    public function test_a_dedicated_server_is_only_offered_where_it_is_in_stock(): void
    {
        $api = $this->spyApi();
        $this->post('/basket/plan', ['type' => 'dedicated', 'plan' => 63567, 'period' => 3]);
        $this->post('/basket/server', ['os' => 'debian-12.0-x86_64', 'panel' => 0, 'hostname' => 'db.mybiz.com', 'extras' => ['managed_services', 'backup']]);
        // $283.50 + 3 months of managed services at $36, which already include backups
        $this->get('/basket')->assertSee('$391.50');
        $this->get('/checkout')->assertSee('Digital Realty/Chicago')->assertDontSee('Coventry');

        $this->post('/checkout', ['datacenter' => 'colohouse'] + self::CUSTOMER);
        $this->post('/checkout/pay', ['terms' => 1, 'rootpass' => 'Str0ng-Pass_1'])->assertOk();
        $this->assertSame('debian-12.0-x86_64', $api->order['dedicated']['os']);
        $this->assertSame(['managed_services' => 1], $api->order['upgrades']);

        // The next server is only in stock elsewhere, so the location must be chosen again.
        $this->post('/basket/plan', ['type' => 'dedicated', 'plan' => 66324, 'period' => 1])->assertSessionHas('notice');
        $this->post('/basket/server', ['os' => 'debian-12.0-x86_64', 'hostname' => 'db.mybiz.com']);
        $this->get('/checkout/review')->assertRedirect('/checkout');
    }

    public function test_semi_dedicated_starts_as_a_trial_at_regular_domain_prices(): void
    {
        $api = $this->spyApi();
        $this->post('/basket/plan', ['type' => 'semi', 'plan' => 36905, 'period' => 1]);
        $this->addDomain();
        $this->get('/basket')->assertSeeInOrder(['Due today', '$30.00', 'free trial', '$20.00'])->assertDontSee('Set up your server');
        $this->pay()->assertOk();
        $this->assertSame(36905, $api->order['plan']);
        $this->assertArrayNotHasKey('vps', $api->order);
    }

    public function test_a_store_without_servers_hides_them(): void
    {
        $this->app->instance(Api::class, new class implements Api
        {
            public function many(array $commands): array
            {
                return (new DemoApi)->many($commands);
            }

            public function command(string $section, string $command, array $parameters = []): array
            {
                if (in_array($command, ['get_semidedicated', 'get_vps', 'get_dedicated'], true)) {
                    throw new ApiException('No plans', 25);
                }

                return (new DemoApi)->command($section, $command, $parameters);
            }
        });
        $this->get('/')->assertOk()->assertDontSee('Need more power?');
        $this->get('/servers/vps')->assertOk()->assertSee('None are available right now');
    }

    public function test_home_page_shows_real_prices_and_nothing_invented(): void
    {
        $this->get('/')->assertSeeInOrder([
            'Everything you need to build,', 'Explore Hosting Plans', 'Find Your Domain', 'What you can count on', 'Claim your name', 'Hosting plans',
            'Starter', '$6.92', '$83.00', 'Business', '$8.75', '$105.00 billed once a year', 'Professional', 'Enterprise', 'Why choose us?',
            'What are you building?', 'Already hosting somewhere else?', 'Our word on it', 'Need more power?', 'Questions, answered', 'Your next big idea deserves a place online.',
        ])
            // $20 with hosting, then the regular $30: the difference between the one and two year prices.
            ->assertSee('$20.00 the first year with hosting')->assertSee('$30.00 each further year')
            // ResellersPanel doesn't sell these, and there are no reviews yet.
            ->assertDontSee('.com.ng')->assertDontSee('What customers say');

        config(['store.reviews' => [['text' => 'They moved my shop overnight.', 'name' => 'Test Person']]]);
        $this->get('/')->assertSee('What customers say')->assertSee('They moved my shop overnight.');
    }

    public function test_further_year_price_is_only_given_when_prices_agree(): void
    {
        $this->assertSame(30.0, Catalog::furtherYear([12 => 30.0, 24 => 60.0]));
        $this->assertNull(Catalog::furtherYear([12 => 16.0, 24 => 12.0]));
        $this->assertNull(Catalog::furtherYear([24 => 192.98]));
    }

    public function test_the_cart_explains_renewals_and_tax(): void
    {
        $this->post('/basket/plan', ['plan' => 1, 'period' => 12]);
        $this->addDomain();
        $this->get('/basket')->assertSee('Business hosting renews every year')->assertSee('mybiz.com costs $30.00 for each further year')
            ->assertSee('Tax depends on your country')->assertSee('Cart, 2 items')->assertSee('noindex', false);
    }

    public function test_search_engines_get_valid_facts(): void
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $this->get('/')->getContent(), $found);
        $facts = array_map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $found[1]);

        $this->assertSame('Organization', $facts[0]['@type']);
        $this->assertSame(['83.00', '105.00', '205.00', '255.00'], array_column(array_column($facts[1]['@graph'], 'offers'), 'price'));
        $this->assertCount(8, $facts[2]['mainEntity']);
        $this->get('/sitemap.xml')->assertOk()->assertSee('/servers/vps')->assertDontSee('/basket');
    }

    public function test_information_pages_load(): void
    {
        foreach (['about' => 'Our word on it', 'control-panel' => 'More than 40 apps', 'data-centers' => 'Coventry', 'website-migration' => 'within 48 hours', 'support' => 'within one hour', 'contact' => '+44 20 3695 1294'] as $page => $text) {
            $this->get("/$page")->assertOk()->assertSee($text);
        }
        $this->get('/nothing-here')->assertNotFound();
        $this->get('/')->assertSee('data-theme-switch', false)->assertSee('99.9% network uptime guarantee')->assertDontSee('99.99%');
    }
}
