<?php

namespace App\Http\Controllers;

use App\Store\Cart;
use App\Store\Catalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    public function __construct(private Cart $cart, private Catalog $catalog) {}

    public function show()
    {
        $this->catalog->warm();

        return view('cart', ['cart' => $this->cart->summary()]);
    }

    public function plan(Request $request)
    {
        $data = $request->validate(['type' => ['nullable', Rule::in(array_keys(Catalog::TYPES))], 'plan' => 'required|integer', 'period' => 'required|integer']);
        $plan = $this->catalog->plans($data['type'] ?? 'hosting')[$data['plan']] ?? null;
        abort_unless($plan && isset($plan['prices'][$data['period']]), 404);

        $replaced = $this->cart->setPlan($plan, (int) $data['period']);

        return redirect()->route('cart')->with('notice', $replaced ? "{$plan['name']} replaced $replaced. Each order can have one plan." : null);
    }

    public function server(Request $request)
    {
        $server = $this->cart->summary()['server'];
        abort_unless($server, 404);

        $request->merge(['hostname' => strtolower(input_text($request->input('hostname')))]);
        $data = $request->validate([
            'os' => ['required', 'string', Rule::in(array_map('strval', array_keys($server['options']['oses'])))],
            'panel' => ['nullable', 'integer'],
            'hostname' => ['nullable', 'max:253', 'regex:/^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.){2,}[a-z][a-z0-9-]*[a-z0-9]$/'],
            'extras' => ['nullable', 'array'],
            'extras.*' => ['string', Rule::in(array_map('strval', array_keys($server['options']['extras'])))],
        ], ['hostname.*' => 'Use a full name with your domain, such as server.mybusiness.com.']);

        $this->cart->setServer([
            'os' => $data['os'], 'panel' => (int) ($data['panel'] ?? 0),
            'hostname' => (string) ($data['hostname'] ?? ''), 'extras' => $data['extras'] ?? [],
        ]);

        return redirect()->route('cart');
    }

    public function removePlan()
    {
        $this->cart->removePlan();

        return redirect()->route('cart');
    }

    public function host(Request $request)
    {
        $request->merge(['host' => preg_replace('#^(https?://)?(www\.)?#', '', strtolower(input_text($request->input('host'))))]);
        $data = $request->validate(
            ['host' => ['required', 'max:253', 'regex:/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z0-9-]{2,}$/']],
            ['host.*' => 'Enter a full domain name, such as mybusiness.com.'],
        );
        $this->cart->setHostedDomain($data['host']);

        return redirect()->route('cart');
    }

    public function addDomain(Request $request)
    {
        $data = $request->validate([
            'sld' => ['required', 'regex:/^(?!-)[a-z0-9-]{1,63}(?<!-)$/'],
            'tld' => ['required', 'string', 'max:63'],
            'type' => ['required', Rule::in(['register', 'transfer'])],
        ]);
        $tld = $this->catalog->tlds()[$data['tld']] ?? null;
        abort_unless($tld && ($data['type'] === 'register' || $tld['can_transfer']), 404);

        $this->cart->putDomain($data['sld'], $data['tld'], ['type' => $data['type']]);

        return redirect()->route('cart');
    }

    public function updateDomain(Request $request, string $domain)
    {
        abort_unless($this->cart->has($domain), 404);
        $data = $request->validate(['years' => 'required|integer|between:1,10', 'epp' => 'nullable|string|max:255', 'id_protect' => 'nullable|boolean']);
        [$sld, $tld] = explode('.', $domain, 2);

        $this->cart->putDomain($sld, $tld, [
            'years' => (int) $data['years'],
            'epp' => trim((string) ($data['epp'] ?? '')),
            'id_protect' => $request->boolean('id_protect'),
        ]);

        return redirect()->route('cart');
    }

    public function removeDomain(string $domain)
    {
        $this->cart->removeDomain($domain);

        return redirect()->route('cart');
    }
}
