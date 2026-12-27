<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Order;
use App\ResellersPanel\ApiException;
use App\Store\Cart;
use App\Store\Catalog;
use App\Store\PlaceOrder;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(private Cart $cart, private Catalog $catalog) {}

    public function details()
    {
        if ($redirect = $this->basketNotReady()) {
            return $redirect;
        }

        $cart = $this->cart->summary();

        return view('checkout.details', [
            'cart' => $cart,
            'countries' => $this->catalog->countries(),
            'datacenters' => $this->catalog->datacenters($cart['plan']),
            'company' => $this->catalog->company(),
            'customer' => session('customer', []),
        ]);
    }

    public function saveDetails(CustomerRequest $request)
    {
        session(['customer' => $request->customer($this->cart)]);

        return redirect()->route('checkout.review');
    }

    public function review()
    {
        if ($redirect = $this->basketNotReady(needsCustomer: true)) {
            return $redirect;
        }

        $cart = $this->cart->summary();

        return view('checkout.review', [
            'cart' => $cart,
            'customer' => session('customer'),
            'company' => $this->catalog->company(),
            'terms' => Catalog::TYPES[$cart['plan']['type'] ?? 'hosting']['terms'],
        ]);
    }

    public function pay(Request $request, PlaceOrder $placeOrder)
    {
        if ($redirect = $this->basketNotReady(needsCustomer: true)) {
            return $redirect;
        }

        $cart = $this->cart->summary();
        $customer = session('customer');
        // The server password goes straight to ResellersPanel and is never stored here.
        $data = $request->validate([
            'terms' => ['accepted'],
            'rootpass' => $cart['server'] ? ['required', 'string', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])[A-Za-z0-9_-]{10,20}$/'] : ['prohibited'],
        ], [
            'terms.accepted' => 'Agree to the terms to continue.',
            'rootpass.*' => 'Use 10 to 20 characters: capital and small letters and numbers. You can also use - and _.',
        ]);

        try {
            $payment = $placeOrder($cart, $customer, (string) $request->ip(), $data['rootpass'] ?? null);
        } catch (ApiException $e) {
            return redirect()->route('checkout.review')->with('error', $this->explain($e));
        }

        return response()->view('checkout.redirect', $payment)->header('Cache-Control', 'no-store');
    }

    /**
     * Payment pages send customers back here, sometimes by cross-site POST. These two
     * routes run without a session, so that POST cannot replace the customer's cookie.
     */
    public function returned(string $uuid)
    {
        $order = Order::where('uuid', $uuid)->firstOrFail();

        if ($order->status !== 'returned') {
            $order->update(['status' => 'returned']);
        }

        return redirect()->route('checkout.thanks', $order, 303);
    }

    public function cancelled(string $uuid)
    {
        $order = Order::where('uuid', $uuid)->firstOrFail();

        if ($order->status === 'submitted') {
            $order->update(['status' => 'cancelled']);
        }

        return redirect()->route('checkout.cancelled', status: 303);
    }

    public function thanks(Order $order)
    {
        $this->cart->clear();
        session()->forget('customer');

        return view('checkout.thanks', compact('order'));
    }

    private function basketNotReady(bool $needsCustomer = false)
    {
        $this->catalog->warm();

        $cart = $this->cart->summary();

        if ($cart['problem']) {
            return redirect()->route('cart')->with('error', $cart['problem']);
        }

        // Another plan may not be offered in the location chosen earlier.
        $location = session('customer.datacenter');
        $moved = $location && ! isset($this->catalog->datacenters($cart['plan'])[$location]);

        return $needsCustomer && (! session('customer') || $moved) ? redirect()->route('checkout') : null;
    }

    private function explain(ApiException $e): string
    {
        $code = $e->getCode();

        return match (true) {
            $code === 1032, $code === 1000 => 'That username is not available. Edit your details and choose another.',
            $code === 13, $code === 1046 => 'One of your domains has just been registered by someone else. Remove it from your basket and choose another.',
            $code === 1042 => 'The transfer code for one of your domains was not accepted. Check it with your current registrar.',
            $code === 41 => 'This server has just gone out of stock in the location you chose. Pick another location or server.',
            // 1001-1372 are complaints about customer or registry details, written for customers.
            $code > 1000 && $code < 1400 && $e->getMessage() !== '' => $e->getMessage(),
            default => 'We could not place your order. You have not been charged. Try again in a few minutes.',
        };
    }
}
