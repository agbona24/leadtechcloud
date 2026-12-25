<?php

namespace App\ResellersPanel;

/** Sample data in the shape ResellersPanel returns, so the site runs without credentials. */
class DemoApi implements Api
{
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
            'products.get_registerdomains' => ['registerdomains' => $this->domains(['com' => 14, 'net' => 16, 'org' => 15, 'co.uk' => 11, 'us' => 12])],
            'products.get_domains' => ['domains' => $this->domains(['com' => 5, 'net' => 6, 'org' => 6])],
            'products.get_id_protect' => ['id_protect' => ['id_protect' => ['prices' => $this->yearly(9, 3)]]],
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
                ['name' => 'demo_us', 'description' => 'United States (sample)', 'services' => ['shared']],
                ['name' => 'demo_uk', 'description' => 'United Kingdom (sample)', 'services' => ['shared']],
            ]],
            'payments.get_payment_methods' => ['processors' => [
                ['name' => 'StripeHosted', 'title' => 'Credit or debit card'],
                ['name' => 'PayPalEC', 'title' => 'PayPal'],
                ['name' => 'Wallet', 'title' => 'Wallet'],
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
        $plan = fn (int $id, string $name, array $monthly, array $services, array $free, int $flags = 0) => [
            'rp_product_id' => $id, 'name' => $name, 'flags' => $flags, 'periods' => array_keys($monthly),
            'free_domains' => $free, 'services' => $services,
            'prices' => collect($monthly)->mapWithKeys(fn ($price, $months) => ["period_$months" => ['USD' => ['price' => $price]]])->all(),
        ];

        return [
            $plan(9001, 'Starter', [1 => 5, 12 => 48], ['disk_space' => 51200000, 'traffic' => 99999, 'domain' => 1, 'mailbox' => 50, 'sql' => 5, 'ssh' => 0], ['com', 'net', 'org']),
            $plan(9002, 'Business', [1 => 9, 12 => 84], ['disk_space' => 0, 'traffic' => 0, 'domain' => 5, 'mailbox' => 500, 'sql' => 30, 'ssh' => 0], ['com', 'net', 'org']),
            $plan(9003, 'Enterprise', [1 => 16, 12 => 156], ['disk_space' => 0, 'traffic' => 0, 'domain' => 99999, 'mailbox' => 99999, 'sql' => 99999, 'ssh' => 1], ['com', 'net', 'org']),
            $plan(9004, 'Domain Manager', [12 => 0], [], [], 1),
        ];
    }

    private function domains(array $prices): array
    {
        return collect($prices)->map(fn ($price, $tld) => ['name' => $tld, 'prices' => $this->yearly($price, 3)])->all();
    }

    private function yearly(int $price, int $years): array
    {
        return collect(range(1, $years))->mapWithKeys(fn ($y) => ['period_'.($y * 12) => ['USD' => ['price' => $price * $y]]])->all();
    }

    private function tlds(): array
    {
        $tld = fn (int $idProtect, array $extra = []) => ['active' => 1, 'transfer' => 1, 'epp' => 1, 'id_protect' => $idProtect, 'extra_attributes' => $extra];

        return [
            'com' => $tld(1), 'net' => $tld(1), 'org' => $tld(1), 'co.uk' => $tld(0),
            'us' => $tld(0, ['us_purpose' => ['name' => 'Application purpose', 'required' => 1, 'type' => 'select', 'options' => [
                'P1' => ['name' => 'For profit', 'key' => 'P1'], 'P3' => ['name' => 'Personal', 'key' => 'P3'],
            ]]]),
        ];
    }
}
