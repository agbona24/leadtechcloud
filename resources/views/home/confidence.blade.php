@if ($reviews = config('store.reviews'))
<section class="band">
  <h2 class="big">What customers say</h2>
  <ul class="reviews">
    @foreach ($reviews as $r)<li><blockquote>{{ $r['text'] }}</blockquote><p><b>{{ $r['name'] }}</b>@isset($r['from']), {{ $r['from'] }}@endisset @isset($r['url'])<br><a href="{{ $r['url'] }}" rel="nofollow">Read it where it was posted</a>@endisset</p></li>@endforeach
  </ul>
</section>
@endif
@php
  $promises = [
      'When we answer' => 'Technical support works around the clock, all year. Sales lines are open on weekdays, 10 am to 6 pm UK time.',
      'What a refund covers' => 'Your first year of cloud hosting, if you ask within 30 days. Domains and renewals can\'t be refunded once they are active.',
      'What you pay' => 'The price in your cart, plus any tax that applies where you live. You see the final amount before you pay.',
  ];
@endphp
@include('partials.guarantees')
<section class="band plain">
  <x-rows :items="$promises" />
  <p class="policies"><a href="{{ route('page', 'about') }}">About us</a><a href="{{ route('legal', 'terms-of-service') }}">Terms of service</a><a href="{{ route('legal', 'refund-policy') }}">Refund policy</a><a href="{{ route('legal', 'privacy-policy') }}">Privacy policy</a><a href="https://www.properstatus.com">Server status</a></p>
</section>
