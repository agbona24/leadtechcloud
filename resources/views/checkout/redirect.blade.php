@extends('layout')
@section('title', 'Placing your order')
@section('content')
<section class="band center">
  <h1>Placing your order</h1>
  <form method="{{ $method }}" action="{{ $url }}" data-auto>
    @foreach ($fields as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
    <p>If nothing happens, use the button.</p>
    <button class="btn">Continue</button>
  </form>
</section>
@endsection
