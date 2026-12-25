@extends('layout')
@section('title', 'Opening payment page')
@section('content')
<section class="band center">
  <h1>Opening the payment page</h1>
  <form method="{{ $method }}" action="{{ $url }}" data-auto>
    @foreach ($fields as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
    <p>If nothing happens, use the button.</p>
    <button class="btn">Continue to payment</button>
  </form>
</section>
@endsection
