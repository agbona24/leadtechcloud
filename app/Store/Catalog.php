<?php

namespace App\Store;

use App\ResellersPanel\Api;
use App\ResellersPanel\ApiException;
use Illuminate\Support\Facades\Log;

/** Everything the store sells, read from ResellersPanel and tidied into simple arrays. */
class Catalog
{
    public const TERMS = [
        'terms-of-service' => ['duoservers_terms', 'Terms of service'],
        'refund-policy' => ['cancellation_refund_policy', 'Cancellation and refund policy'],
        'acceptable-use' => ['aup', 'Acceptable use policy'],
        'service-levels' => ['service_level_guarantees', 'Service level guarantees'],
        'privacy-policy' => ['duoservers_privacy_policy', 'Privacy policy'],
        'domain-agreement' => ['domain_name_registration_agreement', 'Domain registration agreement'],
        'domain-disputes' => ['domain_name_dispute_resolution_policy', 'Domain dispute policy'],
        'id-protection' => ['id_protection_service_agreement', 'ID protection agreement'],
    ];

    public function __construct(private Api $api) {}

    /** Fetch the shop data in one request; the API client reuses it for the rest of the page. */
    public function warm(): void
    {
        $this->api->many([$this->plansCommand(), $this->domainsCommand('get_registerdomains'), $this->domainsCommand('get_domains'), $this->idProtectCommand(), ['domains', 'info']]);
    }

    /** @return array<int, array> hosting plans keyed by id, cheapest first */
    public function plans(): array
    {
        return collect($this->allPlans())->reject(fn ($p) => $p['domain_only'])
            ->sortBy(fn ($p) => $this->monthly($p))->all();
    }

    /** The plan ResellersPanel uses to hold orders that contain only domains. */
    public function domainPlan(): ?array
    {
        return collect($this->allPlans())->firstWhere('domain_only', true);
    }

    /** Lowest price per month across the billing periods. */
    public function monthly(array $plan): float
    {
        return min(array_map(fn ($months) => $plan['prices'][$months] / $months, array_keys($plan['prices'])));
    }

    /** @return array<string, array> extensions on sale, keyed by TLD */
    public function tlds(): array
    {
        $info = $this->api->command('domains', 'info')['tlds'] ?? [];
        $regular = $this->run($this->domainsCommand('get_registerdomains'))['registerdomains'] ?? [];
        $withPlan = $this->run($this->domainsCommand('get_domains'))['domains'] ?? [];
        $tlds = [];

        foreach ($regular as $tld => $product) {
            $register = $this->prices($product['prices_register'] ?? $product['prices'] ?? []);

            if ($register === [] || empty($info[$tld]) || empty($info[$tld]['active'])) {
                continue;
            }

            $promo = $withPlan[$tld] ?? [];
            $tlds[$tld] = [
                'tld' => (string) $tld,
                'register' => $register,
                'transfer' => $this->prices($product['prices_transfer'] ?? $product['prices'] ?? []),
                'with_plan_register' => $this->prices($promo['prices_register'] ?? $promo['prices'] ?? []),
                'with_plan_transfer' => $this->prices($promo['prices_transfer'] ?? $promo['prices'] ?? []),
                'can_transfer' => ! empty($info[$tld]['transfer']),
                'needs_epp' => ! empty($info[$tld]['epp']),
                'id_protect' => ! empty($info[$tld]['id_protect']),
                'attributes' => is_array($info[$tld]['extra_attributes'] ?? null) ? $info[$tld]['extra_attributes'] : [],
            ];
        }

        return $tlds;
    }

    /** @return array<int, float> ID protection prices keyed by months */
    public function idProtection(): array
    {
        $data = $this->run($this->idProtectCommand())['id_protect'] ?? [];

        return $this->prices($data['id_protect']['prices'] ?? $data['prices'] ?? []);
    }

    /** @return array<string, bool> availability keyed by TLD */
    public function check(string $name, array $tlds): array
    {
        $result = $this->api->command('domains', 'check', ['name' => $name, 'tlds' => array_values($tlds)])['result'] ?? [];

        // Some installs return a bare 1/0, others an array with a status.
        return array_map(fn ($r) => (int) (is_array($r) ? ($r['status'] ?? $r['available'] ?? 0) : $r) === 1, $result);
    }

    /** @return array<string, array> countries keyed by ISO2 code */
    public function countries(): array
    {
        return collect($this->api->command('countries', 'get')['countries'] ?? [])
            ->keyBy('iso2')->sortBy('name')->all();
    }

    /** @return array<string, string> data centres for shared hosting, name => description */
    public function datacenters(): array
    {
        return collect($this->api->command('datacenters', 'get_datacenters')['datacenters'] ?? [])
            ->filter(fn ($d) => empty($d['services']) || in_array('shared', (array) $d['services'], true))
            ->mapWithKeys(fn ($d) => [$d['name'] => $d['description'] ?? $d['name']])->all();
    }

    /** @return array<string, array{name: string, title: string, tax: string}> */
    public function paymentMethods(array $customer, float $amount): array
    {
        if (config('resellerspanel.test_mode') && ! config('resellerspanel.demo')) {
            return ['2co' => ['name' => '2co', 'title' => 'Test payment (2Checkout demo)', 'tax' => '']];
        }

        $processors = $this->api->command('payments', 'get_payment_methods', array_filter([
            'store_id' => config('resellerspanel.store_id'),
            'country' => $customer['country'],
            'state' => $customer['state'] ?? '',
            'is_business' => empty($customer['is_business']) ? 0 : 1,
            'currency' => config('resellerspanel.currency'),
            'amount' => $amount,
        ], fn ($v) => $v !== null && $v !== ''))['processors'] ?? [];

        return collect($processors)
            ->filter(fn ($p) => in_array($p['name'] ?? '', config('resellerspanel.payment_methods'), true))
            ->mapWithKeys(fn ($p) => [$p['name'] => [
                'name' => $p['name'],
                'title' => strip_tags((string) ($p['title'] ?? $p['name'])),
                'tax' => strip_tags((string) ($p['tax_text'] ?? '')),
            ]])->all();
    }

    public function company(): array
    {
        return $this->api->command('store_data', 'get_company')['company'] ?? [];
    }

    public function terms(string $type): string
    {
        return (string) ($this->api->command('terms', 'get', ['type' => $type])['content'] ?? '');
    }

    public function usernameIsFree(string $username): bool
    {
        try {
            $this->api->command('validate', 'username_free', ['text' => $username]);

            return true;
        } catch (ApiException $e) {
            if (in_array($e->getCode(), [1000, 1032], true)) {
                return false;
            }
            throw $e;
        }
    }

    /** Whether the registry for this TLD keeps only the registrant contact ("thin"). */
    public function registrantOnly(string $tld): bool
    {
        try {
            $data = $this->api->command('domains', 'get_allowed_contacts')['data'] ?? [];
        } catch (ApiException $e) {
            Log::warning('Could not read domain contact rules', ['code' => $e->getCode()]);

            return false;
        }

        return ($data['tlds'][$tld] ?? null) === 'thin';
    }

    private function allPlans(): array
    {
        return collect($this->run($this->plansCommand())['plans'] ?? [])
            ->map(function ($p) {
                $prices = $this->prices($p['prices'] ?? []);

                return [
                    'id' => (int) $p['rp_product_id'],
                    'name' => (string) $p['name'],
                    'domain_only' => ((int) ($p['flags'] ?? 0) & 1) === 1,
                    'prices' => $prices,
                    'free_domains' => array_values(is_array($p['free_domains'] ?? null) ? $p['free_domains'] : []),
                    'features' => $this->features($p['services'] ?? []),
                ];
            })
            ->filter(fn ($p) => $p['prices'] !== [])
            ->keyBy('id')->all();
    }

    /** Sizes come in units of 1/1024000 GB, with 0 or 99999 meaning unlimited. */
    private function features(array $s): array
    {
        $unlimited = fn ($v) => (int) $v === 0 || (int) $v === 99999;
        $size = fn ($v) => $unlimited($v) ? 'Unlimited' : round($v / 1024000, 1).' GB';
        $count = fn ($v) => (int) $v === 99999 ? 'Unlimited' : (string) (int) $v;

        return array_filter([
            'Storage' => isset($s['disk_space']) ? $size($s['disk_space']) : null,
            'Monthly traffic' => isset($s['traffic']) ? $size($s['traffic']) : null,
            'Websites' => isset($s['domain']) ? $count($s['domain']) : null,
            'Email accounts' => isset($s['mailbox']) ? $count($s['mailbox']) : null,
            'Databases' => isset($s['sql']) ? $count($s['sql']) : null,
            'SSH access' => isset($s['ssh']) ? ((int) $s['ssh'] > 0 ? 'Included' : 'Not included') : null,
        ], fn ($v) => $v !== null);
    }

    /** @return array<int, float> price in the store currency, keyed by months */
    private function prices(array $prices): array
    {
        $out = [];

        foreach ($prices as $period => $currencies) {
            $value = $currencies[config('resellerspanel.currency')] ?? null;
            $value = is_array($value) ? ($value['price'] ?? null) : $value;
            $months = (int) str_replace('period_', '', (string) $period);

            if (is_numeric($value) && $months > 0) {
                $out[$months] = (float) $value;
            }
        }
        ksort($out);

        return $out;
    }

    private function run(array $command): array
    {
        return $this->api->command(...$command);
    }

    private function priceOptions(): array
    {
        return ['prices' => ['price'], 'currencies' => [config('resellerspanel.currency')], 'no_collapse' => 1, 'periods_no_collapse' => 1, 'prices_no_collapse' => 1, 'currencies_no_collapse' => 1];
    }

    private function plansCommand(): array
    {
        return ['products', 'get_plans', ['offered' => 1] + $this->priceOptions()];
    }

    private function domainsCommand(string $command): array
    {
        return ['products', $command, ['active' => 1, 'price_options' => 1] + $this->priceOptions()];
    }

    private function idProtectCommand(): array
    {
        return ['products', 'get_id_protect', $this->priceOptions()];
    }
}
