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
        'semi-dedicated-terms' => ['semi_terms_of_service', 'Semi-dedicated terms of service'],
        'semi-dedicated-acceptable-use' => ['aup_semi', 'Semi-dedicated acceptable use policy'],
        'vps-terms' => ['vps_terms', 'VPS terms of service'],
        'vps-acceptable-use' => ['aup_vps', 'VPS acceptable use policy'],
        'dedicated-terms' => ['dedicated_terms_of_service', 'Dedicated server terms of service'],
        'dedicated-acceptable-use' => ['acceptable_use_policy_dedicated', 'Dedicated server acceptable use policy'],
    ];

    /**
     * Each kind of plan: the command that lists it, the name data centres use for it, and
     * its terms. "order" marks servers that need their own settings, and names the
     * order parameter those settings go in.
     */
    public const TYPES = [
        'hosting' => ['command' => 'get_plans', 'service' => 'shared', 'terms' => ['terms-of-service', 'acceptable-use']],
        'semi' => ['command' => 'get_semidedicated', 'service' => 'semidedicated', 'terms' => ['semi-dedicated-terms', 'semi-dedicated-acceptable-use']],
        'kvm' => ['command' => 'get_vps', 'vps_type' => 'kvm', 'service' => 'kvm', 'terms' => ['vps-terms', 'vps-acceptable-use'], 'order' => 'vps'],
        'openvz' => ['command' => 'get_vps', 'vps_type' => 'openvz', 'service' => 'vps_solusvm', 'terms' => ['vps-terms', 'vps-acceptable-use'], 'order' => 'vps'],
        'dedicated' => ['command' => 'get_dedicated', 'service' => 'dedicated', 'terms' => ['dedicated-terms', 'dedicated-acceptable-use'], 'order' => 'dedicated'],
    ];

    /** Server add-ons sold at checkout, by the name ResellersPanel gives them. */
    private const EXTRAS = [
        'managed_services' => ['Managed services', 'ResellersPanel monitors the server, backs it up every week and helps with software.'],
        'backup' => ['Backup storage', 'Separate space for copies of your files.'],
        'installation_troubleshooting' => ['Installation help', 'An administrator installs or fixes software for you once.'],
    ];

    public function __construct(private Api $api) {}

    /** Fetch the shop data in one request; the API client reuses it for the rest of the page. */
    public function warm(): void
    {
        $this->api->many([$this->plansCommand('hosting'), $this->domainsCommand('get_registerdomains'), $this->domainsCommand('get_domains'), $this->idProtectCommand(), ['domains', 'info']]);
    }

    /** Fetch every server plan in one request. */
    public function warmServers(): void
    {
        $this->api->many([...array_map($this->plansCommand(...), ['semi', 'kvm', 'openvz', 'dedicated']), ['products', 'get_dedicated_stock']]);
    }

    /** @return array<int, array> plans of one type keyed by id, cheapest first */
    public function plans(string $type = 'hosting'): array
    {
        return collect($this->allPlans($type))->reject(fn ($p) => $p['domain_only'])
            ->sortBy(fn ($p) => $this->monthly($p))->all();
    }

    /** Who a hosting plan suits, worked out from what it includes. */
    public function suits(array $plan): string
    {
        $sites = $plan['features']['Websites'] ?? null;

        if ($for = $plan['type'] === 'hosting' ? config("store.plans.{$plan['id']}.for") : null) {
            return $for;
        }

        return match (true) {
            ($plan['features']['SSH access'] ?? '') === 'Included' => 'For developers who need SSH access.',
            $sites === '1' => 'For your first website.',
            $sites === 'Unlimited' => 'For as many websites as you like.',
            $sites !== null => "For a business with up to $sites websites.",
            default => 'For websites of any kind.',
        };
    }

    /** The plan to recommend: the one marked in config/store.php, or the cheapest with room for more than one website. */
    public function recommended(array $plans): ?int
    {
        return collect($plans)->first(fn ($p) => config("store.plans.{$p['id']}.recommended"))['id']
            ?? collect($plans)->first(fn ($p) => ($p['features']['Websites'] ?? '1') !== '1')['id'] ?? null;
    }

    /** The extensions people ask for most, limited to those on sale. */
    public function popularTlds(int $limit): array
    {
        $tlds = $this->tlds();

        return collect(config('store.popular_tlds'))->filter(fn ($t) => isset($tlds[$t]))->take($limit)
            ->map(fn ($t) => $tlds[$t])->values()->all();
    }

    /**
     * What each further year of a domain costs today. ResellersPanel has no separate renewal price,
     * so this is only given when its one-year and longer prices agree with each other.
     */
    public static function furtherYear(array $prices): ?float
    {
        return isset($prices[12], $prices[24]) && abs($prices[24] - 2 * $prices[12]) < 0.01 ? $prices[12] : null;
    }

    /** Price per month on the shortest billing period, which is what a new customer pays first. */
    public function fromPrice(array $types): ?float
    {
        return collect($types)->flatMap(fn ($t) => $this->plans($t))
            ->map(fn ($p) => reset($p['prices']) / array_key_first($p['prices']))->min();
    }

    /**
     * What a customer can choose for a VPS or dedicated server.
     *
     * @return array{oses: array, extras: array} operating systems keyed by image, each with its
     *                                           control panels, and add-ons keyed as orders expect them
     */
    public function serverOptions(array $plan): array
    {
        $vps = array_intersect_key(self::TYPES[$plan['type']], ['vps_type' => 1]);
        $osCommand = ['oses', $vps ? 'vps_os' : 'dedicated_os', $vps];
        $upgradeCommand = ['products', $vps ? 'get_vps_upgrades' : 'get_dedicated_upgrades', $vps + ['id_key' => 1, 'price_options' => 1, 'periods' => [1]] + $this->priceOptions()];
        $this->api->many([$osCommand, $upgradeCommand]);

        $upgrades = collect($this->run($upgradeCommand)['upgrades'] ?? [])->map(fn ($u, $id) => $u + [
            'id' => (int) ($u['rp_product_id'] ?? $id), 'monthly' => $this->prices($u['prices'] ?? [])[1] ?? null,
        ])->keyBy('id');

        // Hepsia is free and not always priced. Leave out any other panel without a price.
        $panel = fn ($name, $id) => match (true) {
            (int) $id === 0 => null,
            isset($upgrades[$id]['monthly']) => ['name' => $name, 'monthly' => $upgrades[$id]['monthly']],
            $name === 'Hepsia' => ['name' => $name, 'monthly' => 0.0],
            default => null,
        };

        return [
            'oses' => collect($this->run($osCommand)[$osCommand[1]] ?? [])->mapWithKeys(fn ($os) => [(string) $os['image'] => [
                'name' => (string) $os['os'],
                'panels' => collect($os['panel'] ?? [])->map($panel)->filter()->sortBy('monthly')->all(),
            ]])->all(),
            'extras' => $upgrades->filter(fn ($u) => isset(self::EXTRAS[$u['name']], $u['monthly']) && ! in_array($u['name'], $plan['includes'], true))
                // The order takes add-ons by id for a VPS and by name for a dedicated server.
                ->mapWithKeys(fn ($u) => [$vps ? $u['id'] : $u['name'] => [
                    'code' => $u['name'], 'name' => self::EXTRAS[$u['name']][0], 'about' => self::EXTRAS[$u['name']][1],
                    'price' => $u['monthly'], 'once' => $u['name'] === 'installation_troubleshooting',
                ]])->all(),
        ];
    }

    /** The plan ResellersPanel uses to hold orders that contain only domains. */
    public function domainPlan(): ?array
    {
        return collect($this->allPlans('hosting'))->firstWhere('domain_only', true);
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
                'further_year' => self::furtherYear($register),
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

    /** @return array<string, string> data centres a plan can go in, name => description; shared hosting if no plan is given */
    public function datacenters(?array $plan = null): array
    {
        $service = self::TYPES[$plan['type'] ?? 'hosting']['service'];

        return collect($this->api->command('datacenters', 'get_datacenters')['datacenters'] ?? [])
            ->filter(fn ($d) => empty($d['services']) || in_array($service, (array) $d['services'], true))
            ->filter(fn ($d) => ! isset($plan['stock']) || in_array($d['name'], $plan['stock'], true))
            ->mapWithKeys(fn ($d) => [$d['name'] => $d['description'] ?? $d['name']])->all();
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

    private function allPlans(string $type): array
    {
        try {
            $plans = $this->run($this->plansCommand($type))['plans'] ?? [];
            $stock = $type === 'dedicated' ? $this->api->command('products', 'get_dedicated_stock')['stocks'] ?? [] : null;
        } catch (ApiException $e) {
            // The store does not offer this kind of plan.
            if ($type !== 'hosting' && in_array($e->getCode(), [22, 25], true)) {
                return [];
            }
            throw $e;
        }

        return collect($plans)
            ->map(function ($p) use ($type, $stock) {
                $services = $p['services'] ?? [];

                return [
                    'id' => (int) $p['rp_product_id'],
                    'type' => $type,
                    'name' => ($type === 'hosting' ? config("store.plans.{$p['rp_product_id']}.name") : null) ?? (string) $p['name'],
                    'domain_only' => $type === 'hosting' && ((int) ($p['flags'] ?? 0) & 1) === 1,
                    'prices' => $this->prices($p['prices'] ?? []),
                    'trial_days' => (int) ($services['trial_period'] ?? 0),
                    'features' => $this->features($services, $type),
                    // Add-ons that already come with the plan.
                    'includes' => array_keys(array_filter(array_intersect_key($services, self::EXTRAS))),
                ] + ($stock === null ? [] : ['stock' => array_keys(array_filter((array) ($stock[$p['rp_product_id']] ?? [])))]);
            })
            ->filter(fn ($p) => $p['prices'] !== [] && ($p['stock'] ?? null) !== [])
            ->keyBy('id')->all();
    }

    /** Sizes come in units of 1/1024000 GB, with 0 or 99999 meaning unlimited. */
    private function features(array $s, string $type): array
    {
        $unlimited = fn ($v) => (int) $v === 0 || (int) $v === 99999;
        $size = fn ($v) => match (true) {
            $unlimited($v) => 'Unlimited',
            $v >= 1024000000 => round($v / 1024000000, 1).' TB',
            default => round($v / 1024000, 1).' GB',
        };
        $count = fn ($v) => (int) $v === 99999 ? 'Unlimited' : (string) (int) $v;
        $has = fn (string $key, callable $show) => isset($s[$key]) ? $show($s[$key]) : null;

        $features = match (true) {
            $type === 'dedicated' => [
                'Processor' => $has('processor', fn ($v) => trim(strip_tags((string) $v))),
                'Memory' => $has('ram', fn ($v) => trim("$v GB ".($s['ram_type'] ?? ''))),
                'Storage' => $has('disk_space', fn ($v) => max(1, (int) ($s['hdd'] ?? 1)).' x '.$size($v).' '.str_ireplace('nvme', 'NVMe', $s['hdd_type'] ?? '')),
                'Monthly traffic' => $has('traffic', $size),
            ],
            isset(self::TYPES[$type]['vps_type']) => [
                'Processor' => $has('vcpu', fn ($v) => (int) $v.((int) $v === 1 ? ' core' : ' cores')),
                'Memory' => $has('guaranteed_ram', fn ($v) => $v >= 1024 ? round($v / 1024, 1).' GB' : "$v MB"),
                'Storage' => $has('disk_space', $size),
                'Monthly traffic' => $has('traffic', $size),
                'Managed services' => empty($s['managed_services']) ? null : 'Included',
            ],
            default => [
                'Websites' => $has('domain', $count),
                'Storage' => $has('disk_space', $size),
                'Bandwidth' => $has('traffic', $size),
                'Email accounts' => $has('mailbox', $count),
                'Databases' => $has('sql', $count),
                'SSH access' => $has('ssh', fn ($v) => (int) $v > 0 ? 'Included' : 'Not included'),
                // Part of every account on the hosting platform, so the API doesn't list them.
                'SSL certificates' => 'Free',
                'Backups' => 'Daily',
            ],
        };

        return array_filter($features, fn ($v) => $v !== null);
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

    private function plansCommand(string $type): array
    {
        return ['products', self::TYPES[$type]['command'], array_intersect_key(self::TYPES[$type], ['vps_type' => 1]) + ['offered' => 1] + $this->priceOptions()];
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
