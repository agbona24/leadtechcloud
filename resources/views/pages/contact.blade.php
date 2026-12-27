@extends('layout')
@section('title', 'Contact')
@section('description', 'Call our sales team or send us a message.')
@section('content')
<section class="band">
  <h1 class="big">Talk to us</h1>
  <div class="split">
    <div>
      <h2>Call sales</h2>
      <dl class="phones">
        <div><dt>United States, toll free</dt><dd><a href="tel:+18552110932">+1 855 211 0932</a></dd></div>
        <div><dt>United Kingdom</dt><dd><a href="tel:+442036951294">+44 20 3695 1294</a></dd></div>
        <div><dt>International</dt><dd><a href="tel:+17275464678">+1 727 546 4678</a></dd></div>
      </dl>
      <p>Phone lines are open on weekdays, 10 am to 6 pm UK time. That is 5 am to 1 pm in New York.</p>
    </div>
    <div class="summary">
      <h2>Already a customer?</h2>
      <p>Technical support answers tickets day and night, within one hour. <a href="{{ route('page', 'support') }}">Get support</a></p>
      @if (config('resellerspanel.original_store_url'))<p class="next"><a class="btn" href="{{ config('resellerspanel.original_store_url') }}/contacts/">Send a message</a></p>@endif
    </div>
  </div>
</section>
@endsection
