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
            'products.get_semidedicated' => ['plans' => $this->semi()],
            'products.get_vps' => ['plans' => $this->vps($p['vps_type'])],
            'products.get_dedicated' => ['plans' => $this->dedicated()],
            'products.get_dedicated_stock' => ['stocks' => [
                65557 => ['colohouse' => 1], 66324 => ['ukservers' => 1], 63567 => ['colohouse' => 1], 60550 => ['colohouse' => 1, 'ukservers' => 1],
                60554 => ['colohouse' => 1], 64894 => ['colohouse' => 1], 65246 => ['colohouse' => 0],
            ]],
            'products.get_vps_upgrades' => ['upgrades' => $this->upgrades([
                44722 => ['Hepsia', 0], 37082 => ['cPanel (5 Accounts)', 24.5], 64617 => ['cPanel (30 Accounts)', 39], 64618 => ['cPanel (100 Accounts)', 61.5],
                37084 => ['ips', 3], 39126 => ['installation_troubleshooting', 62],
            ] + ($p['vps_type'] === 'kvm' ? [] : [38947 => ['managed_services', 16]]))],
            'products.get_dedicated_upgrades' => ['upgrades' => $this->upgrades([
                64621 => ['cPanel (200 Accounts)', 102], 64622 => ['cPanel (300 Accounts)', 144], 38550 => ['ips', 5],
                38948 => ['managed_services', 36], 39130 => ['backup', 12], 39128 => ['installation_troubleshooting', 66],
            ])],
            'oses.vps_os' => ['vps_os' => $p['vps_type'] === 'kvm' ? $this->systems([
                'linux_almalinux_10_ext4_edition' => 'AlmaLinux 10 (64 bit)', 'linux_almalinux_9_ext4_edition' => 'AlmaLinux 9 (64 bit)',
                'linux_debian_12_minimal' => 'Debian 12', 'linux_debian_13_minimal' => 'Debian 13',
                'linux_ubuntu_server_2204_minimal' => 'Ubuntu 22.04 LTS (64 bit)', 'linux_ubuntu_server_2404_minimal' => 'Ubuntu 24.04 LTS (64 bit)',
                'linux_fedora_42_minimal' => 'Fedora 42', 'unix_freebsd_143_minimal' => 'FreeBSD 14.3',
                'linux_opensuse_15_minimal' => 'openSUSE Leap 15', 'linux_rocky_linux_10_latest' => 'Rocky Linux 10 Latest',
            ], ['almalinux' => [44722 => 'Hepsia', 37082 => 'cPanel (5 Accounts)', 64617 => 'cPanel (30 Accounts)', 64618 => 'cPanel (100 Accounts)']]) : $this->systems([
                'almalinux-8-x86_64' => 'AlmaLinux 8 (64 bit)', 'almalinux-9-x86_64' => 'AlmaLinux 9 (64 bit)', 'debian-12.0-x86_64' => 'Debian 12.0 (64 bit)',
                'ubuntu-24.04-x86_64' => 'Ubuntu 24.04 LTS (64 bit)', 'ubuntu-22.04-x86_64' => 'Ubuntu 22.04 LTS (64 bit)',
            ], ['almalinux' => [44722 => 'Hepsia']])],
            'oses.dedicated_os' => ['dedicated_os' => $this->systems([
                'almalinux-9-x86_64' => 'AlmaLinux 9 (64 bit)', 'almalinux-8-x86_64' => 'AlmaLinux 8 (64 bit)', 'rockylinux-9-x86_64' => 'RockyLinux 9 (64 bit)',
                'debian-12.0-x86_64' => 'Debian 12.0 (64 bit)', 'ubuntu-24.04-x86_64' => 'Ubuntu 24.04 LTS (64 bit)',
            ], ['almalinux-8' => [39129 => 'Hepsia', 64621 => 'cPanel (200 Accounts)', 64622 => 'cPanel (300 Accounts)'], '' => [39129 => 'Hepsia']])],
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
                ['name' => 'ukservers', 'description' => 'UK Servers/Coventry, United Kingdom', 'services' => ['shared', 'semidedicated', 'kvm', 'dedicated']],
                ['name' => 'colohouse', 'description' => 'Digital Realty/Chicago, United States', 'services' => ['shared', 'semidedicated', 'kvm', 'dedicated']],
                ['name' => 'sis_group', 'description' => 'Amaze/Sydney, Australia', 'services' => ['shared', 'semidedicated', 'kvm']],
                ['name' => 'ficolo', 'description' => 'Glesys/Pori, Finland', 'services' => ['shared', 'semidedicated', 'vps_solusvm']],
                ['name' => 's3c', 'description' => 'S3C/Sofia, Bulgaria', 'services' => ['shared', 'semidedicated', 'vps_solusvm']],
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

    private function semi(): array
    {
        return collect([36905 => ['Semi Base', 20], 36906 => ['Semi Pro', 30]])->map(fn ($p, $id) => [
            'rp_product_id' => $id, 'name' => $p[0], 'prices' => $this->prices([1 => $p[1]]),
            'services' => ['disk_space' => 0, 'traffic' => 0, 'domain' => 99999, 'mailbox' => 99999, 'sql' => 99999, 'trial_period' => 30],
        ])->values()->all();
    }

    private function vps(string $type): array
    {
        // name, price, cores, memory GB, disk GB, traffic TB, managed
        $plans = $type === 'kvm'
            ? [59974 => ['KVM 4', 14.5, 2, 4, 80, 4, 0], 59975 => ['KVM 8', 29, 4, 8, 160, 5, 0], 65600 => ['KVM 16', 58, 6, 16, 320, 6, 0], 65601 => ['KVM 32', 115, 8, 32, 480, 7, 0]]
            : [65705 => ['OVZC', 14.5, 2, 4, 80, 3, 0], 65706 => ['OVZD', 29, 4, 8, 160, 5, 1], 65707 => ['OVZI', 58, 8, 16, 320, 6, 1]];

        return collect($plans)->map(fn ($p, $id) => [
            'rp_product_id' => $id, 'name' => $p[0], 'prices' => $this->prices([1 => $p[1]]),
            'services' => ['vcpu' => $p[2], 'guaranteed_ram' => $p[3] * 1024, 'disk_space' => $p[4] * 1024000, 'traffic' => $p[5] * 1024000000, 'ips' => 1,
                'control_panel' => 1, 'managed_services' => $p[6], 'installation_troubleshooting' => $p[6] * 30],
        ])->values()->all();
    }

    private function dedicated(): array
    {
        // name, monthly price, processor, memory GB, memory type, disk GB, disk type, traffic TB
        return collect([
            60550 => ['Xeon E3 v5', 85, 'Xeon E3-1260L V5 2.10 GHz (4 Cores)', 16, 'DDR4', 240, 'SSD', 10],
            63567 => ['Xeon D', 105, 'Xeon D-1541 2.1 GHz (8 Cores)', 16, 'DDR4 ECC REG', 240, 'SSD', 10],
            66324 => ['Xeon E5 2630L v4', 119, 'Intel Xeon E5 2630L v4 1.80 GHz (10 Cores)', 32, 'DDR4', 240, 'SSD', 20],
            60554 => ['Xeon E5 2620 v3', 120, 'Intel Xeon E5-2620 v3 2.40 GHz (6 Cores)', 16, 'DDR4', 240, 'SSD', 20],
            65246 => ['Xeon Scalable 6c', 127, 'Xeon 3204/similar 1.9 GHz (6 Cores)', 16, 'DDR4 ECC REG', 240, 'nvme', 10],
            65557 => ['Xeon E5 2650L v4', 160, 'Intel Xeon E5-2650L V4 1.70 GHz (14 Cores)', 32, 'DDR4', 240, 'SSD', 20],
            64894 => ['Xeon Scalable 16c', 205, 'Xeon 6130/similar 2.1 GHz (16 Cores)', 64, 'DDR4 ECC REG', 480, 'nvme', 15],
        ])->map(fn ($p, $id) => [
            'rp_product_id' => $id, 'name' => $p[0], 'prices' => $this->prices([1 => $p[1], 3 => $p[1] * 2.7, 6 => $p[1] * 4.8]),
            'services' => ['processor' => $p[2], 'ram' => $p[3], 'ram_type' => $p[4], 'hdd' => 2, 'disk_space' => $p[5] * 1024000, 'hdd_type' => $p[6], 'traffic' => $p[7] * 1024000000, 'ips' => 1],
        ])->values()->all();
    }

    private function upgrades(array $items): array
    {
        return collect($items)->map(fn ($u, $id) => ['rp_product_id' => $id, 'name' => $u[0], 'full_name' => $u[0], 'prices' => $this->prices([1 => $u[1]])])->all();
    }

    /** Panels are given for systems whose image name contains the key; the first match wins. */
    private function systems(array $names, array $panels): array
    {
        return collect($names)->map(fn ($name, $image) => [
            'image' => $image, 'os' => $name,
            'panel' => collect($panels)->first(fn ($p, $match) => str_contains($image, $match), []) + [0 => 'None'],
        ])->values()->all();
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
