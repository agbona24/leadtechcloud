<?php

namespace App\Store;

use Illuminate\Support\Facades\Session;

/**
 * The visitor's basket. Only choices are kept in the session; prices are always
 * looked up again, so a stale or tampered basket cannot carry an old price.
 */
class Cart
{
    public function __construct(private Catalog $catalog) {}

    public function setPlan(int $id, int $months): void
    {
        $this->put(['plan' => $id, 'period' => $months]);
    }

    public function removePlan(): void
    {
        $this->put(['plan' => null, 'period' => null, 'host' => null]);
    }

    /** Use a domain the customer already owns, without registering or moving it. */
    public function setHostedDomain(?string $domain): void
    {
        $this->put(['host' => $domain]);
    }

    public function putDomain(string $sld, string $tld, array $options): void
    {
        $domains = $this->data()['domains'];
        $current = $domains["$sld.$tld"] ?? ['type' => 'register', 'years' => null, 'epp' => '', 'id_protect' => false];
        $domains["$sld.$tld"] = ['sld' => $sld, 'tld' => $tld] + $options + $current;
        $this->put(['domains' => $domains, 'host' => null]);
    }

    public function has(string $domain): bool
    {
        return isset($this->data()['domains'][$domain]);
    }

    public function removeDomain(string $domain): void
    {
        $domains = $this->data()['domains'];
        unset($domains[$domain]);
        $this->put(['domains' => $domains]);
    }

    public function count(): int
    {
        $data = $this->data();

        return count($data['domains']) + ($data['plan'] ? 1 : 0);
    }

    public function clear(): void
    {
        Session::forget('cart');
    }

    /**
     * Price the basket. Items that are no longer on sale are left out.
     *
     * @return array{plan: ?array, host: ?string, domains: array, total: float, due_now: float, problem: ?string}
     */
    public function summary(): array
    {
        $data = $this->data();

        if ($this->count() === 0) {
            return ['plan' => null, 'host' => null, 'domains' => [], 'total' => 0.0, 'due_now' => 0.0, 'problem' => 'Your basket is empty.'];
        }

        $plan = $data['plan'] ? ($this->catalog->plans()[$data['plan']] ?? null) : null;

        if ($plan) {
            $months = isset($plan['prices'][$data['period']]) ? $data['period'] : array_key_last($plan['prices']);
            $plan += ['months' => $months, 'price' => $plan['prices'][$months]];
        }

        $tlds = $data['domains'] ? $this->catalog->tlds() : [];
        $protection = $data['domains'] ? $this->catalog->idProtection() : [];
        $domains = [];
        $planPriceUsed = false;

        foreach ($data['domains'] as $name => $item) {
            $tld = $tlds[$item['tld']] ?? null;
            if (! $tld) {
                continue;
            }

            $type = $item['type'] === 'transfer' && $tld['can_transfer'] ? 'transfer' : 'register';
            $prices = $tld[$type];
            $special = false;

            // One domain per hosting order gets the "with plan" price, wherever that is lower.
            if ($plan && $plan['months'] > 1 && ! $planPriceUsed) {
                foreach ($prices as $m => $price) {
                    if (isset($tld["with_plan_$type"][$m]) && $tld["with_plan_$type"][$m] < $price) {
                        $prices[$m] = $tld["with_plan_$type"][$m];
                        $planPriceUsed = $special = true;
                    }
                }
            }
            if ($prices === []) {
                continue;
            }

            $months = isset($prices[12 * (int) $item['years']]) ? 12 * (int) $item['years'] : array_key_first($prices);
            $canProtect = $tld['id_protect'] && isset($protection[$months]);
            $protect = $canProtect && $item['id_protect'];

            $domains[$name] = [
                'name' => $name, 'sld' => $item['sld'], 'tld' => $item['tld'], 'type' => $type,
                'years' => intdiv($months, 12), 'price' => $prices[$months], 'prices' => $prices, 'plan_price' => $special,
                'needs_epp' => $type === 'transfer' && $tld['needs_epp'], 'epp' => $item['epp'],
                'can_protect' => $canProtect, 'id_protect' => $protect, 'protect_price' => $protection[$months] ?? 0.0,
                'attributes' => $tld['attributes'],
            ];
        }

        $domainTotal = array_sum(array_map(fn ($d) => $d['price'] + ($d['id_protect'] ? $d['protect_price'] : 0), $domains));
        $total = ($plan['price'] ?? 0.0) + $domainTotal;
        // The free trial covers the hosting plan only.
        $dueNow = ! empty($plan['trial_days']) ? (float) $domainTotal : $total;
        $missingEpp = collect($domains)->first(fn ($d) => $d['needs_epp'] && $d['epp'] === '');

        $problem = match (true) {
            ! $plan && ! $domains => 'The items in your basket are no longer on sale.',
            $plan && ! $domains && ! $data['host'] => 'Choose a domain for your hosting plan.',
            (bool) $missingEpp => 'Enter the transfer code for '.($missingEpp['name'] ?? '').'.',
            default => null,
        };

        return ['plan' => $plan, 'host' => $domains ? null : $data['host'], 'domains' => $domains, 'total' => $total, 'due_now' => $dueNow, 'problem' => $problem];
    }

    private function data(): array
    {
        return Session::get('cart', []) + ['plan' => null, 'period' => null, 'host' => null, 'domains' => []];
    }

    private function put(array $changes): void
    {
        Session::put('cart', $changes + $this->data());
    }
}
