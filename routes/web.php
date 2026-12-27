<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DomainController;
use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'home'])->name('home');
Route::get('/domains', DomainController::class)->middleware('throttle:30,1,search')->name('domains');
Route::get('/servers/{kind}', [StoreController::class, 'servers'])->whereIn('kind', array_keys(StoreController::SERVERS))->name('servers');
Route::get('/sitemap.xml', [StoreController::class, 'sitemap'])->name('sitemap');
Route::get('/{page}', fn (string $page) => view("pages.$page"))
    ->whereIn('page', StoreController::PAGES)->name('page');
Route::get('/legal/{page}', [StoreController::class, 'legal'])->name('legal');

Route::controller(CartController::class)->prefix('basket')->group(function () {
    Route::get('/', 'show')->name('cart');
    Route::post('/plan', 'plan')->name('cart.plan');
    Route::delete('/plan', 'removePlan')->name('cart.plan.remove');
    Route::post('/server', 'server')->name('cart.server');
    Route::post('/host', 'host')->name('cart.host');
    Route::post('/domains', 'addDomain')->name('cart.domain.add');
    Route::patch('/domains/{domain}', 'updateDomain')->name('cart.domain.update');
    Route::delete('/domains/{domain}', 'removeDomain')->name('cart.domain.remove');
});

Route::controller(CheckoutController::class)->prefix('checkout')->group(function () {
    Route::get('/', 'details')->name('checkout');
    Route::post('/', 'saveDetails')->middleware('throttle:15,1,details')->name('checkout.save');
    Route::get('/review', 'review')->name('checkout.review');
    Route::post('/pay', 'pay')->middleware('throttle:6,1,pay')->name('checkout.pay');
    Route::get('/thanks/{order}', 'thanks')->name('checkout.thanks');
    Route::view('/cancelled', 'checkout.cancelled')->name('checkout.cancelled');

    Route::withoutMiddleware('web')->group(function () {
        Route::match(['get', 'post'], '/return/{uuid}', 'returned')->name('payment.return');
        Route::match(['get', 'post'], '/cancel/{uuid}', 'cancelled')->name('payment.cancel');
    });
});
