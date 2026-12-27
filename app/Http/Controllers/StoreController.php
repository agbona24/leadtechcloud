<?php

namespace App\Http\Controllers;

use App\ResellersPanel\ApiException;
use App\Store\Catalog;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class StoreController extends Controller
{
    /** Server pages: heading, description and the types of plan each one lists. */
    public const SERVERS = [
        'semi-dedicated' => ['title' => 'Semi-dedicated servers', 'line' => 'More processing power for busy websites, with nothing to manage.', 'image' => 'semi', 'types' => ['semi']],
        'vps' => ['title' => 'VPS', 'line' => 'Your own virtual server with full root access.', 'image' => 'vps', 'types' => ['kvm', 'openvz']],
        'dedicated' => ['title' => 'Dedicated servers', 'line' => 'A whole physical server for your business alone.', 'image' => 'dedicated', 'types' => ['dedicated']],
    ];

    public function home(Catalog $catalog)
    {
        try {
            $catalog->warm();
            $plans = $catalog->plans();
            $tlds = $catalog->tlds();
            $datacenters = $catalog->datacenters();
        } catch (ApiException $e) {
            // Keep the site up when ResellersPanel is unreachable.
            report($e);
            $plans = $tlds = $datacenters = [];
        }

        try {
            $catalog->warmServers();
            $servers = collect(self::SERVERS)->map(fn ($s) => $s + ['from' => $catalog->fromPrice($s['types'])])->whereNotNull('from')->all();
        } catch (ApiException $e) {
            report($e);
            $servers = [];
        }

        // Suggest the cheapest plan with room for more than one website.
        $suggested = collect($plans)->first(fn ($p) => ($p['features']['Websites'] ?? '1') !== '1')['id'] ?? null;

        return view('home', compact('suggested', 'plans', 'tlds', 'datacenters', 'catalog', 'servers'));
    }

    public function servers(string $kind, Catalog $catalog)
    {
        $catalog->warmServers();
        $page = self::SERVERS[$kind];
        $groups = collect($page['types'])->mapWithKeys(fn ($type) => [$type => $catalog->plans($type)])->filter()->all();

        return view('servers', $page + [
            'kind' => $kind, 'groups' => $groups,
            'locations' => collect($groups)->map(fn ($plans) => collect($plans)->flatMap(fn ($p) => $catalog->datacenters($p))->unique()->values()->all())->all(),
        ]);
    }

    public function legal(string $page, Catalog $catalog)
    {
        [$type, $title] = Catalog::TERMS[$page] ?? abort(404);

        // Placeholders that only ResellersPanel's own order form fills in.
        $html = str_replace(['%current_url%', '%base_links_url%', '%cpu_usage_table%'], '', $catalog->terms($type));

        $sanitizer = new HtmlSanitizer((new HtmlSanitizerConfig)->allowSafeElements()->allowRelativeLinks()->withMaxInputLength(-1));

        return view('legal', ['title' => $title, 'html' => $sanitizer->sanitize($html)]);
    }
}
