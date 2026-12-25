<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Order;
use App\ResellersPanel\ApiException;
use App\Store\Cart;
use App\Store\Catalog;
use App\Store\PlaceOrder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(private Cart $cart, private Catalog $catalog) {}

    public function details()
    {
        if ($redirect = $this->basketNotReady()) {
            return $redirect;
        }

        return view('checkout.details', [
            'cart' => $this->cart->summary(),
            'countries' => $this->catalog->countries(),
            'datacenters' => $this->catalog->datacenters(),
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
            'methods' => $this->catalog->paymentMethods(session('customer'), $cart['total']),
            'company' => $this->catalog->company(),
        ]);
    }

    public function pay(Request $request, PlaceOrder $placeOrder)
    {
        if ($redirect = $this->basketNotReady(needsCustomer: true)) {
            return $redirect;
        }

        $cart = $this->cart->summary();
        $customer = session('customer');
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys($this->catalog->paymentMethods($customer, $cart['total'])))],
            'terms' => ['accepted'],
        ], ['terms.accepted' => 'Agree to the terms to continue.']);

        try {
            $payment = $placeOrder($cart, $customer, $data['payment_method'], $request->ip());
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

        if ($order->status === 'sent_to_payment') {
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

        if ($problem = $this->cart->summary()['problem']) {
            return redirect()->route('cart')->with('error', $problem);
        }

        return $needsCustomer && ! session('customer') ? redirect()->route('checkout') : null;
    }

    private function explain(ApiException $e): string
    {
        $code = $e->getCode();

        return match (true) {
            $code === 1032, $code === 1000 => 'That username is not available. Edit your details and choose another.',
            $code === 13, $code === 1046 => 'One of your domains has just been registered by someone else. Remove it from your basket and choose another.',
            $code === 1042 => 'The transfer code for one of your domains was not accepted. Check it with your current registrar.',
            in_array($code, [36, 1022, 1172], true) => 'That payment method is not available for this order. Choose another one.',
            // 1001-1372 are complaints about customer or registry details, written for customers.
            $code > 1000 && $code < 1400 && $e->getMessage() !== '' => $e->getMessage(),
            default => 'We could not start your payment. You have not been charged. Try again in a few minutes.',
        };
    }
}
