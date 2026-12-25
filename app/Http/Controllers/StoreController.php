<?php

namespace App\Http\Controllers;

use App\ResellersPanel\ApiException;
use App\Store\Catalog;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class StoreController extends Controller
{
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

        return view('home', compact('plans', 'tlds', 'datacenters', 'catalog'));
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
