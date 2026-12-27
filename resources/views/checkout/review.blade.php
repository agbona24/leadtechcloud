@extends('layout')
@section('title', 'Review your order')
@section('content')
<section class="band">
  <h1>Review your order</h1>
  <x-path :at="2" />
  @if (session('error'))<p class="alert" role="alert">{{ session('error') }}</p>@endif
  <div class="split">
    <div>
      <section class="item">
        <header><h2>Your details</h2><a href="{{ route('checkout') }}">Edit</a></header>
        <p>{{ $customer['firstname'] }} {{ $customer['lastname'] }}<br>{{ $customer['email'] }}<br>{{ $customer['phone'] }}<br>
        {{ collect([$customer['address1'], $customer['address2'] ?? null, $customer['city'], $customer['state'], $customer['zip'], $customer['country']])->filter()->implode(', ') }}<br>
        Username: <b>{{ $customer['username'] }}</b></p>
      </section>
      @if ($cart['server'])
      <section class="item">
        <header><h2>Your server</h2><a href="{{ route('cart') }}">Edit</a></header>
        <p><b>{{ $cart['server']['hostname'] }}</b><br>{{ $cart['server']['os_name'] }}<br>Control panel: {{ $cart['server']['panel_name'] }}</p>
      </section>
      @endif
      <form class="fields" method="post" action="{{ route('checkout.pay') }}">
        @csrf
        @if ($cart['server'])
        <x-field name="rootpass" type="password" label="Choose a password for your server" autocomplete="new-password" maxlength="20" hint="10 to 20 letters and numbers, with at least one capital. Save it now: we don't keep a copy." required />
        @endif
        <p>
          @if ($cart['due_now'] == 0)
          You don't pay anything today. Some features are limited during the free trial. You can pay at any time in your control panel to keep the hosting and unlock everything.
          @elseif ($cart['due_now'] < $cart['total'])
          Your hosting starts with a free trial. You pay for your domains after you place the order.
          @else
          You pay after you place the order.
          @endif
        </p>
        <div>
          <label class="check"><input type="checkbox" name="terms" value="1"> <span>I agree to the <a href="{{ route('legal', $terms[0]) }}" target="_blank">terms of service</a>, <a href="{{ route('legal', $terms[1]) }}" target="_blank">acceptable use policy</a>, <a href="{{ route('legal', 'refund-policy') }}" target="_blank">cancellation and refund policy</a>, <a href="{{ route('legal', 'privacy-policy') }}" target="_blank">privacy policy</a>@if ($cart['domains']) and <a href="{{ route('legal', 'domain-agreement') }}" target="_blank">domain registration agreement</a>@endif. My details may be stored in the server location I chose.</span></label>
          @error('terms')<em>{{ $message }}</em>@enderror
        </div>
        <button class="btn">{{ $cart['due_now'] == 0 ? 'Start free trial' : 'Place order' }}</button>
      </form>
    </div>
    <div>@include('partials.summary')</div>
  </div>
  @include('partials.company')
</section>
@endsection
