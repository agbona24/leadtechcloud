@extends('layout')
@section('title', 'Thank you')
@section('content')
<section class="band center">
  <h1>Thank you for your order</h1>
  @if ($order->is_test)
  <p>This was a test order. Nothing was charged or set up.</p>
  @else
  <p>Once your payment is confirmed, we'll email your login details. If nothing arrives, check your spam folder.</p>
  @endif
  <p class="small">Order reference: {{ $order->uuid }}</p>
  <p><a class="btn ghost" href="{{ route('home') }}">Back to the home page</a></p>
</section>
@endsection
