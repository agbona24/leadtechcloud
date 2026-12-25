<?php

namespace App\Providers;

use App\ResellersPanel\Api;
use App\ResellersPanel\DemoApi;
use App\ResellersPanel\HttpApi;
use App\Store\Cart;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Api::class, function () {
            $config = config('resellerspanel');

            return $config['demo']
                ? new DemoApi
                : new HttpApi($config['url'], (string) $config['store_name'], (string) $config['password'], $config['timeout']);
        });
    }

    public function boot(): void
    {
        // Hosts often handle HTTPS before PHP, which would otherwise see plain http.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        View::composer('layout', fn ($view) => $view->with('cartCount', app(Cart::class)->count()));
    }
}
