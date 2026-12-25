<?php

namespace App\Providers;

use App\ResellersPanel\Api;
use App\ResellersPanel\DemoApi;
use App\ResellersPanel\HttpApi;
use App\Store\Cart;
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
        View::composer('layout', fn ($view) => $view->with('cartCount', app(Cart::class)->count()));
    }
}
