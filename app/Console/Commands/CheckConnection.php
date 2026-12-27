<?php

namespace App\Console\Commands;

use App\ResellersPanel\ApiException;
use App\Store\Catalog;
use Illuminate\Console\Command;

class CheckConnection extends Command
{
    protected $signature = 'resellerspanel:check';

    protected $description = 'Check the ResellersPanel connection and show what the store will sell (places no orders)';

    public function handle(Catalog $catalog): int
    {
        if (config('resellerspanel.demo')) {
            $this->warn('Demo mode is on: this is sample data. Set RESELLERSPANEL_DEMO=false to test the real connection.');
        }

        $checks = [
            'Hosting plans' => fn () => collect($catalog->plans())->map(fn ($p) => $p['name'].' ('.implode('/', array_keys($p['prices'])).' months)')->implode(', '),
            ...collect(['semi' => 'Semi-dedicated', 'kvm' => 'VPS (KVM)', 'openvz' => 'VPS (OpenVZ)', 'dedicated' => 'Dedicated servers'])->mapWithKeys(fn ($label, $type) => [
                $label => fn () => collect($catalog->plans($type))->map(fn ($p) => $p['name'])->implode(', '),
                "$label locations" => fn () => implode(', ', $catalog->datacenters(['type' => $type])),
            ])->all(),
            ...collect(['kvm' => 'VPS (KVM)', 'openvz' => 'VPS (OpenVZ)', 'dedicated' => 'Dedicated servers'])->mapWithKeys(fn ($label, $type) => [
                "$label systems" => fn () => ($plan = collect($catalog->plans($type))->first()) ? implode(', ', array_column($catalog->serverOptions($plan)['oses'], 'name')) : '',
            ])->all(),
            'Domain-only plan' => fn () => $catalog->domainPlan()['name'] ?? '',
            'Domain extensions' => fn () => count($catalog->tlds()) ?: '',
            'Data centres' => fn () => implode(', ', $catalog->datacenters()),
            'Countries' => fn () => count($catalog->countries()) ?: '',
            'Domain search' => fn () => json_encode($catalog->check('example', ['com'])),
            'Billing company' => fn () => $catalog->company()['name'] ?? '',
            'Terms of service' => fn () => $catalog->terms('duoservers_terms') !== '' ? 'loaded' : '',
        ];
        $ok = true;

        foreach ($checks as $label => $check) {
            try {
                $value = (string) $check();
                $value !== '' && $value !== '[]' ? $this->line("<info>OK</info>    $label: $value") : $this->line("<comment>EMPTY</comment> $label");
                $ok = $ok && $value !== '' && $value !== '[]';
            } catch (ApiException $e) {
                $ok = false;
                $this->line("<error>FAIL</error>  $label: {$e->getMessage()} (code {$e->getCode()})");
            }
        }

        $this->newLine();
        $this->line('Orders: '.(config('resellerspanel.test_mode') ? 'TEST MODE, nothing is charged' : 'LIVE'));

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
