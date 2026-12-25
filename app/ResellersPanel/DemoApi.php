<?php

namespace App\ResellersPanel;

/**
 * Preview data in the shape ResellersPanel returns, so the site runs without credentials.
 * Plans and prices (USD) were copied from the public Lead Tech Cloud store in December 2026.
 */
class DemoApi implements Api
{
    private const REGISTER = [
        'com' => [12 => 30, 24 => 60, 36 => 90],
        'net' => [12 => 25, 24 => 50, 36 => 75],
        'org' => [12 => 25, 24 => 50, 36 => 75],
        'info' => [12 => 40, 24 => 80, 36 => 120],
        'biz' => [12 => 21.5, 24 => 43, 36 => 64.5],
        'us' => [12 => 20, 24 => 40, 36 => 60],
        'uk' => [12 => 16, 24 => 12, 36 => 18],
        'co.uk' => [12 => 16, 24 => 12, 36 => 18],
        'eu' => [12 => 9, 24 => 18, 36 => 27],
        'ca' => [12 => 20.5, 24 => 41, 36 => 61.5],
        'co' => [12 => 41.5, 24 => 83, 36 => 124.5],
        'io' => [12 => 67.99, 24 => 135.98, 36 => 203.97],
        'ai' => [24 => 192.98, 36 => 289.47, 48 => 385.96],
        'shop' => [12 => 42.49, 24 => 84.98, 36 => 127.47],
        'store' => [12 => 51, 24 => 102, 36 => 153],
        'online' => [12 => 36, 24 => 72, 36 => 108],
        'site' => [12 => 35, 24 => 70, 36 => 105],
        'xyz' => [12 => 17, 24 => 34, 36 => 51],
        'co.za' => [12 => 24],
        'de' => [12 => 13.5],
        'fr' => [12 => 12.05],
    ];

    private const WITH_PLAN = [
        'com' => [12 => 20, 24 => 50, 36 => 80],
        'net' => [12 => 20, 24 => 45, 36 => 70],
        'org' => [12 => 20, 24 => 45, 36 => 70],
        'info' => [12 => 20.5, 24 => 60.5, 36 => 100.5],
        'biz' => [12 => 16, 24 => 37.5, 36 => 59],
        'us' => [12 => 9, 24 => 29, 36 => 49],
        'uk' => [12 => 7, 24 => 23, 36 => 19],
        'co.uk' => [12 => 7, 24 => 23, 36 => 19],
        'eu' => [12 => 7, 24 => 16, 36 => 25],
        'store' => [12 => 49, 24 => 100, 36 => 151],
        'online' => [12 => 33, 24 => 69, 36 => 105],
        'site' => [12 => 25, 24 => 60, 36 => 95],
        'de' => [12 => 10.5],
        'fr' => [12 => 10],
    ];

    private const NO_ID_PROTECTION = ['us', 'uk', 'co.uk', 'eu', 'ca', 'io', 'ai', 'shop', 'co.za', 'de', 'fr'];

    private const NO_TRANSFER_CODE = ['uk', 'co.uk', 'shop', 'co.za'];

    public function many(array $commands): array
    {
        return array_map(fn ($c) => $this->respond($c[0], $c[1], $c[2] ?? []), $commands);
    }

    public function command(string $section, string $command, array $parameters = []): array
    {
        $result = $this->respond($section, $command, $parameters);

        if ($result['error_code'] !== 0) {
            throw new ApiException($result['error_msg'], $result['error_code']);
        }

        return $result;
    }

    private function respond(string $section, string $command, array $p): array
    {
        $data = match ("$section.$command") {
            'products.get_plans' => ['plans' => $this->plans()],
            'products.get_registerdomains' => ['registerdomains' => $this->domains(self::REGISTER)],
            'products.get_domains' => ['domains' => $this->domains(self::WITH_PLAN)],
            'products.get_id_protect' => ['id_protect' => ['id_protect' => ['prices' => $this->prices([12 => 7.5, 24 => 15, 36 => 22.5])]]],
            'domains.info' => ['tlds' => $this->tlds()],
            'domains.get_allowed_contacts' => ['data' => ['tlds' => ['com' => 'thin', 'net' => 'thin', 'org' => 'full', 'co.uk' => 'full', 'us' => 'full']]],
            'domains.check' => ['result' => collect($p['tlds'] ?? [])->mapWithKeys(fn ($tld) => [$tld => (int) ! in_array($p['name'], ['google', 'example', 'taken'], true)])->all()],
            'countries.get' => ['countries' => [
                ['name' => 'France', 'iso2' => 'FR', 'eu' => 1],
                ['name' => 'Ghana', 'iso2' => 'GH'],
                ['name' => 'Nigeria', 'iso2' => 'NG'],
                ['name' => 'United Kingdom', 'iso2' => 'GB'],
                ['name' => 'United States', 'iso2' => 'US'],
            ]],
            'datacenters.get_datacenters' => ['datacenters' => [
                ['name' => 'ukservers', 'description' => 'UK Servers/Coventry, United Kingdom', 'services' => ['shared']],
                ['name' => 'colohouse', 'description' => 'Digital Realty/Chicago, United States', 'services' => ['shared']],
                ['name' => 'sis_group', 'description' => 'Amaze/Sydney, Australia', 'services' => ['shared']],
                ['name' => 'ficolo', 'description' => 'Glesys/Pori, Finland', 'services' => ['shared']],
                ['name' => 's3c', 'description' => 'S3C/Sofia, Bulgaria', 'services' => ['shared']],
            ]],
            'store_data.get_company' => ['company' => [
                'name' => 'Sample Provider Ltd.', 'address1' => '1 Sample Street', 'city' => 'London', 'country' => 'United Kingdom',
                'us_phones' => ['+1-202-555-0100'], 'billing_email' => 'billing@example.com',
            ]],
            'terms.get' => ['content' => '<p>Sample text. The live site shows the current ResellersPanel document here.</p>'],
            'validate.username_free' => [],
            'order.create' => ['temporary_id' => 1, 'redirect' => 1, 'redirect_url' => $p['return_url'], 'method' => 'GET', 'parameters' => []],
            default => null,
        };

        return $data === null
            ? ['error_code' => 3, 'error_msg' => 'Not available in demo mode.']
            : ['error_code' => 0, 'error_msg' => '', 'ttl' => 0] + $data;
    }

    private function plans(): array
    {
        $plan = fn (int $id, string $name, float $year, array $services, int $flags = 0) => [
            'rp_product_id' => $id, 'name' => $name, 'flags' => $flags, 'periods' => [12],
            'services' => $services + ['trial_period' => $flags ? 0 : 30], 'prices' => $this->prices([12 => $year]),
        ];
        $services = fn (int $domains, int $mailboxes, int $databases, int $ssh) => [
            'disk_space' => 0, 'traffic' => 0, 'domain' => $domains, 'mailbox' => $mailboxes, 'sql' => $databases, 'ssh' => $ssh,
        ];

        return [
            $plan(1, 'Regular', 105, $services(5, 500, 20, 0)),
            $plan(2, 'Advanced', 205, $services(99999, 99999, 99999, 0)),
            $plan(44, 'Professional', 255, $services(99999, 99999, 99999, 1)),
            $plan(44029, 'Simple', 83, $services(1, 100, 5, 0)),
            $plan(42211, 'Domain Manager', 0, [], 1),
        ];
    }

    private function domains(array $products): array
    {
        return collect($products)->map(fn ($prices, $tld) => ['name' => $tld, 'prices' => $this->prices($prices)])->all();
    }

    private function prices(array $byMonths): array
    {
        return collect($byMonths)->mapWithKeys(fn ($price, $months) => ["period_$months" => ['USD' => ['price' => $price]]])->all();
    }

    private function tlds(): array
    {
        return collect(self::REGISTER)->map(fn ($prices, $tld) => [
            'active' => 1, 'transfer' => 1,
            'epp' => (int) ! in_array($tld, self::NO_TRANSFER_CODE, true),
            'id_protect' => (int) ! in_array($tld, self::NO_ID_PROTECTION, true),
            'extra_attributes' => $tld !== 'us' ? [] : ['us_purpose' => ['name' => 'Application purpose', 'required' => 1, 'type' => 'select', 'options' => [
                'P1' => ['name' => 'For profit', 'key' => 'P1'], 'P3' => ['name' => 'Personal', 'key' => 'P3'],
            ]]],
        ])->all();
    }
}
