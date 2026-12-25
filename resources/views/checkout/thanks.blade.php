@extends('layout')
@section('title', 'Thank you')
@section('content')
<section class="band center">
  <h1>Thank you for your order</h1>
  @if ($order->is_test)
  <p>This was a test order. Nothing was charged or set up.</p>
  @else
  <p>We'll email your control panel login. If nothing arrives, check your spam folder. If you ordered domains, they are registered once your payment is confirmed.</p>
  @endif
  @if (config('resellerspanel.control_panel_url'))<p><a class="btn" href="{{ config('resellerspanel.control_panel_url') }}">Sign in to your control panel</a></p>@endif
  <p class="small">Order reference: {{ $order->uuid }}</p>
  <p><a class="btn ghost" href="{{ route('home') }}">Back to the home page</a></p>
</section>
@endsection
