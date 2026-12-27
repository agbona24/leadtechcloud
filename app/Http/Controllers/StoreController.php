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
        'vps' => ['title' => 'VPS hosting', 'line' => 'Your own virtual server with full root access.', 'image' => 'vps', 'types' => ['kvm', 'openvz']],
        'semi-dedicated' => ['title' => 'Semi-dedicated servers', 'line' => 'More processing power for busy websites, with nothing to manage.', 'image' => 'semi', 'types' => ['semi']],
        'dedicated' => ['title' => 'Dedicated servers', 'line' => 'A whole physical server for your business alone.', 'image' => 'dedicated', 'types' => ['dedicated']],
    ];

    public const PAGES = ['about', 'control-panel', 'data-centers', 'website-migration', 'support', 'contact'];

    public function home(Catalog $catalog)
    {
        try {
            $catalog->warm();
            $plans = $catalog->plans();
            $tlds = $catalog->tlds();
            $popular = $catalog->popularTlds(6);
            $datacenters = $catalog->datacenters();
        } catch (ApiException $e) {
            // Keep the site up when ResellersPanel is unreachable.
            report($e);
            $plans = $tlds = $popular = $datacenters = [];
        }

        try {
            $catalog->warmServers();
            $servers = collect(self::SERVERS)->map(fn ($s) => $s + ['from' => $catalog->fromPrice($s['types'])])->whereNotNull('from')->all();
        } catch (ApiException $e) {
            report($e);
            $servers = [];
        }

        $suggested = $catalog->recommended($plans);
        $trial = collect($plans)->min('trial_days');

        return view('home', compact('suggested', 'trial', 'plans', 'tlds', 'popular', 'datacenters', 'catalog', 'servers'));
    }

    public function sitemap()
    {
        $urls = [route('home'), route('domains'), ...array_map(fn ($k) => route('servers', $k), array_keys(self::SERVERS)),
            ...array_map(fn ($p) => route('page', $p), self::PAGES), ...array_map(fn ($p) => route('legal', $p), array_keys(Catalog::TERMS))];

        return response()->view('sitemap', compact('urls'))->header('Content-Type', 'application/xml');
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
