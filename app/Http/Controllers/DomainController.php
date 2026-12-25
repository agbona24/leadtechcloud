<?php

namespace App\Http\Controllers;

use App\Store\Cart;
use App\Store\Catalog;
use Illuminate\Http\Request;

class DomainController extends Controller
{
    /** Extensions checked when the visitor types a name without one. */
    private const POPULAR = ['com', 'net', 'org', 'io', 'co', 'info', 'biz', 'co.uk', 'us', 'eu'];

    public function __invoke(Request $request, Catalog $catalog, Cart $cart)
    {
        $query = $this->clean(input_text($request->query('domain')));

        if ($query === '') {
            return view('domains', ['query' => '', 'results' => [], 'tlds' => $catalog->tlds(), 'cart' => $cart, 'error' => null]);
        }

        [$sld, $wanted] = array_pad(explode('.', $query, 2), 2, null);
        $tlds = $catalog->tlds();
        $error = null;
        $results = [];

        if (! preg_match('/^(?!-)[a-z0-9-]{1,63}(?<!-)$/', $sld)) {
            $error = 'Use only letters, numbers and hyphens, for example mybusiness.com.';
        } else {
            if ($wanted !== null && ! isset($tlds[$wanted])) {
                $error = "We don't sell .$wanted domains yet. Here are the extensions we do sell.";
            }

            $check = collect([$wanted, ...self::POPULAR])->filter(fn ($t) => $t !== null && isset($tlds[$t]))->unique()->take(8);
            $check = $check->isEmpty() ? collect($tlds)->keys()->map(fn ($t) => (string) $t)->take(8) : $check;
            $available = $check->isEmpty() ? [] : $catalog->check($sld, $check->all());

            foreach ($check as $tld) {
                if (isset($available[$tld])) {
                    $results[] = $tlds[$tld] + ['sld' => $sld, 'name' => "$sld.$tld", 'available' => $available[$tld]];
                }
            }
        }

        return view('domains', compact('query', 'results', 'tlds', 'cart', 'error'));
    }

    private function clean(string $input): string
    {
        $input = strtolower(trim(substr($input, 0, 255)));
        $input = preg_replace('#^https?://#', '', $input);
        $input = preg_replace('#^www\.#', '', $input);

        return rtrim(str_replace(' ', '', explode('/', $input)[0]), '.');
    }
}
