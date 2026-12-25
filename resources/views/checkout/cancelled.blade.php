@extends('layout')
@section('title', 'Payment cancelled')
@section('content')
<section class="band center">
  <h1>Payment cancelled</h1>
  <p>Your basket is still here if you want to try again.</p>
  <p><a class="btn" href="{{ route('checkout.review') }}">Return to your order</a></p>
</section>
@endsection
