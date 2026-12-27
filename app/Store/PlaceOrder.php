<?php

namespace App\Store;

use App\Models\Order;
use App\ResellersPanel\Api;
use App\ResellersPanel\ApiException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Submits the basket to ResellersPanel and returns the page to send the customer to next. */
class PlaceOrder
{
    public function __construct(private Api $api, private Catalog $catalog) {}

    /** @return array{order: Order, url: string, method: string, fields: array<string, string>} */
    public function __invoke(array $cart, array $customer, string $ip, #[\SensitiveParameter] ?string $rootPassword = null): array
    {
        $planId = $cart['plan']['id'] ?? $this->catalog->domainPlan()['id'] ?? null;

        if (! $planId) {
            throw new ApiException('This store has no plan for domain-only orders.', 37);
        }

        $test = config('resellerspanel.demo') || config('resellerspanel.test_mode');

        // ResellersPanel documents "2co" as the payment method for test orders.
        $method = config('resellerspanel.test_mode') ? '2co' : config('resellerspanel.signup_method');

        $order = Order::create([
            'uuid' => (string) Str::uuid(),
            'status' => 'started',
            'is_test' => $test,
            'username' => $customer['username'],
            'email' => $customer['email'],
            'country' => $customer['country'],
            'plan' => $cart['plan']['name'] ?? null,
            'domains' => $cart['host'] ? [$cart['host']] : array_keys($cart['domains']),
            'currency' => config('resellerspanel.currency'),
            'estimated_total' => $cart['total'],
            'payment_method' => $method,
        ]);

        try {
            $result = $this->api->command('order', 'create', $this->parameters($cart, $customer, $planId, $method, $ip, $order) + $this->server($cart, $rootPassword));
            // A free trial can finish without a page to visit.
            $url = (string) ($result['redirect_url'] ?? '') ?: route('payment.return', $order->uuid);

            if (! empty($result['redirect_url']) && ! config('resellerspanel.demo') && ! Str::startsWith($url, 'https://')) {
                throw new ApiException('ResellersPanel returned an unsafe page address.');
            }
        } catch (ApiException $e) {
            $order->update(['status' => 'failed', 'error_code' => $e->getCode()]);
            Log::warning('Order was not accepted', ['order' => $order->uuid, 'code' => $e->getCode(), 'message' => $e->getMessage()]);
            throw $e;
        }

        $order->update(['status' => 'submitted', 'temporary_id' => $result['temporary_id'] ?? null]);

        return [
            'order' => $order,
            'url' => $url,
            'method' => strtoupper((string) ($result['method'] ?? 'POST')) === 'GET' ? 'GET' : 'POST',
            'fields' => collect($result['parameters'] ?? [])->mapWithKeys(fn ($p) => [(string) $p['key'] => (string) $p['value']])->all(),
        ];
    }

    private function parameters(array $cart, array $c, int $planId, string $method, string $ip, Order $order): array
    {
        $address = collect($c)->only(['firstname', 'lastname', 'email', 'address1', 'address2', 'city', 'state', 'zip', 'country', 'phone'])->filter()->all();

        return $address + array_filter([
            'username' => $c['username'],
            'company_name' => $c['company_name'] ?? null,
            'vat_number' => $c['vat_number'] ?? null,
            'datacenter' => $c['datacenter'] ?? null,
            'store_id' => config('resellerspanel.store_id'),
        ]) + [
            'ip' => $ip,
            'is_business' => empty($c['is_business']) ? 0 : 1,
            'currency' => config('resellerspanel.currency'),
            'plan' => $planId,
            'period' => $cart['plan']['months'] ?? 12,
            'price_type' => 'price',
            'payment_method' => $method,
            'return_url' => route('payment.return', $order->uuid),
            'cancel_url' => route('payment.cancel', $order->uuid),
            'signup_from' => Str::limit((string) parse_url(config('app.url'), PHP_URL_HOST), 128, ''),
            'domains' => $this->domains($cart, $c),
        ] + (config('resellerspanel.test_mode') ? ['TEST_MODE' => 1] : []);
    }

    /** Settings for a VPS or dedicated server. */
    private function server(array $cart, #[\SensitiveParameter] ?string $rootPassword): array
    {
        if (! $server = $cart['server']) {
            return [];
        }

        return [
            Catalog::TYPES[$cart['plan']['type']]['order'] => ['os' => $server['os'], 'hostname' => $server['hostname'], 'rootpass' => $rootPassword],
            'upgrades' => array_filter(['panel' => $server['panel']]) + array_fill_keys($server['extras'], 1),
        ];
    }

    private function domains(array $cart, array $c): array
    {
        if ($cart['host']) {
            return [['type' => 'host', 'domain' => $cart['host']]];
        }

        // The domain with the plan price goes first; ResellersPanel applies the offer to it.
        return collect($cart['domains'])->sortByDesc('plan_price')->values()->map(fn ($d) => array_filter([
            'type' => $d['type'],
            'sld' => $d['sld'],
            'tld' => $d['tld'],
            'period' => $d['years'],
            'epp' => $d['type'] === 'transfer' ? $d['epp'] : null,
            'id_protect' => $d['id_protect'] ? 1 : null,
            'extra_attributes' => array_filter($c['extra_attributes'][$d['name']] ?? []),
            'contacts' => $this->contacts($d['tld'], $c),
        ]))->all();
    }

    private function contacts(string $tld, array $c): array
    {
        $fields = array_filter([
            'firstname' => $c['firstname'], 'lastname' => $c['lastname'],
            'address1' => $c['address1'], 'address2' => $c['address2'] ?? null,
            'postalcode' => $c['zip'], 'city' => $c['city'], 'stateprovince' => $c['state'],
            'country' => $c['country'], 'emailaddress' => $c['email'], 'phone' => $c['phone'],
        ]);
        $contacts = [];

        foreach ($this->catalog->registrantOnly($tld) ? ['registrant'] : ['registrant', 'admin', 'tech', 'billing'] as $role) {
            foreach ($fields as $key => $value) {
                $contacts[$role.$key] = $value;
            }
        }

        // Naming a company makes it the legal owner, so it needs the customer's explicit consent.
        if (! empty($c['company_owns_domains']) && ! empty($c['company_name'])) {
            $contacts['registrantorganizationname'] = $c['company_name'];
            $contacts['registrantorganizationname_acknowledged'] = 1;
        }

        return $contacts;
    }
}
