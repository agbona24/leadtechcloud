@extends('layout')
@section('title', 'Payment')
@section('content')
<section class="band">
  <h1>Review and pay</h1>
  @if (session('error'))<p class="alert" role="alert">{{ session('error') }}</p>@endif
  <div class="split">
    <div>
      <section class="item">
        <header><h2>Your details</h2><a href="{{ route('checkout') }}">Edit</a></header>
        <p>{{ $customer['firstname'] }} {{ $customer['lastname'] }}<br>{{ $customer['email'] }}<br>{{ $customer['phone'] }}<br>
        {{ collect([$customer['address1'], $customer['address2'] ?? null, $customer['city'], $customer['state'], $customer['zip'], $customer['country']])->filter()->implode(', ') }}<br>
        Username: <b>{{ $customer['username'] }}</b></p>
      </section>
      <form class="fields" method="post" action="{{ route('checkout.pay') }}">
        @csrf
        <fieldset>
          <legend>How would you like to pay?</legend>
          @forelse ($methods as $m)
          <label class="check pay"><input type="radio" name="payment_method" value="{{ $m['name'] }}" @checked(old('payment_method') === $m['name'] || (! old('payment_method') && $loop->first))> <span>{{ $m['title'] }}@if ($m['tax'])<small>{{ $m['tax'] }}</small>@endif</span></label>
          @empty
          <p class="alert">No payment methods are available for your country right now. Please try again later.</p>
          @endforelse
          @error('payment_method')<em>{{ $message }}</em>@enderror
        </fieldset>
        <div>
          <label class="check"><input type="checkbox" name="terms" value="1"> <span>I agree to the <a href="{{ route('legal', 'terms-of-service') }}" target="_blank">terms of service</a>, <a href="{{ route('legal', 'acceptable-use') }}" target="_blank">acceptable use policy</a>, <a href="{{ route('legal', 'refund-policy') }}" target="_blank">cancellation and refund policy</a>, <a href="{{ route('legal', 'privacy-policy') }}" target="_blank">privacy policy</a>@if ($cart['domains']) and <a href="{{ route('legal', 'domain-agreement') }}" target="_blank">domain registration agreement</a>@endif.</span></label>
          @error('terms')<em>{{ $message }}</em>@enderror
        </div>
        @if ($methods)<button class="btn">Go to secure payment</button>@endif
      </form>
    </div>
    <div>@include('partials.summary')</div>
  </div>
  @include('partials.company')
</section>
@endsection
