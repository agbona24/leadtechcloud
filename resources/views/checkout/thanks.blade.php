@extends('layout')
@section('title', 'Thank you')
@section('content')
<section class="band center">
  <h1>Thank you for your order</h1>
  @if ($order->is_test)
  <p>This was a test order. Nothing was charged or set up.</p>
  @else
  <h2>What happens next</h2>
  <ol class="next-steps">
    <li>We email the login for your control panel. If nothing arrives, check your spam folder.</li>
    <li>Any domains you ordered are registered once your payment is confirmed.</li>
    <li>Sign in to build your site, or <a href="{{ route('page', 'website-migration') }}">ask us to move one you already have</a>.</li>
  </ol>
  @endif
  @if (config('resellerspanel.control_panel_url'))<p><a class="btn" href="{{ config('resellerspanel.control_panel_url') }}">Sign in to your control panel</a></p>@endif
  <p class="small">Order reference: {{ $order->uuid }}</p>
  <p><a class="btn ghost" href="{{ route('home') }}">Back to the home page</a></p>
</section>
@endsection
