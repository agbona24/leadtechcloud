<?php

namespace Tests\Feature;

use App\Models\Order;
use App\ResellersPanel\Api;
use App\ResellersPanel\ApiException;
use App\ResellersPanel\DemoApi;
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
        $this->get('/')->assertOk()->assertSee('Regular')->assertSee('$8.75')->assertSee('VPS')->assertDontSee('Domain Manager');
        $this->get('/domains')->assertOk()->assertSee('.co.uk');
        $this->get('/domains?domain=https://www.MyBiz.com/page')->assertOk()->assertSee('mybiz.com')->assertSee('Add to basket');
        $this->get('/domains?domain=taken.com')->assertSee('I own this, transfer it');
        $this->get('/domains?domain=bad_name!')->assertSee('Use only letters');
        $this->get('/domains?domain[]=x')->assertOk();
        $this->post('/basket/host', ['host' => ['x']])->assertSessionHasErrors('host');
        $this->post('/checkout/return/unknown')->assertNotFound();
        $this->get('/legal/terms-of-service')->assertOk();
        $this->get('/legal/nope')->assertNotFound();
        $this->get('/basket')->assertSee('Your basket is empty');
    }

    public function test_home_page_survives_an_api_outage(): void
    {
        $down = $this->createStub(Api::class);
        $down->method('many')->willThrowException(new ApiException('down'));
        $down->method('command')->willThrowException(new ApiException('down'));
        $this->app->instance(Api::class, $down);

        $this->get('/')->assertOk()->assertSee('be shown right now', false);
        $this->get('/domains')->assertStatus(503)->assertSee('Your basket is safe');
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
        $this->get('/basket')->assertSee('Your basket is empty');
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
}
