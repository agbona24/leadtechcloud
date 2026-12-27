@props(['plan', 'monthly', 'fit', 'recommended' => false, 'picture' => 1])
@php
    $months = array_key_last($plan['prices']);
    $price = $plan['prices'][$months];
    $yearly = count($plan['prices']) === 1;
@endphp
<article id="plan-{{ $plan['id'] }}" @class(['plan', 'pick' => $recommended])>
  <header>
    @if ($recommended)<p class="flag">Recommended</p>@endif
    <img src="{{ asset("img/plan-$picture.webp?v=3") }}" alt="" width="900" height="1000" loading="lazy">
    <h3>{{ $plan['name'] }}</h3>
    <p class="fit">{{ $fit }}</p>
  </header>
  <div class="cost">
    <p class="price">{{ money($monthly) }}<small> a month</small></p>
    <p class="term">{{ money($price) }} billed {{ $months === 12 ? 'once a year' : 'every '.billing_period($months) }}@if ($plan['trial_days']), after {{ $plan['trial_days'] }} days free @endif</p>
  </div>
  <form method="post" action="{{ route('cart.plan') }}">
    @csrf
    <input type="hidden" name="plan" value="{{ $plan['id'] }}">
    @if ($yearly)
    <input type="hidden" name="period" value="{{ $months }}">
    @else
    <label for="period-{{ $plan['id'] }}">Pay for</label>
    <select id="period-{{ $plan['id'] }}" name="period">@foreach ($plan['prices'] as $m => $p)<option value="{{ $m }}" @selected($loop->last)>{{ billing_period($m) }}: {{ money($p) }}</option>@endforeach</select>
    @endif
    <button @class(['btn', 'ghost' => ! $recommended])>{{ $plan['trial_days'] ? 'Try' : 'Choose' }} {{ $plan['name'] }}{{ $plan['trial_days'] ? ' free' : '' }}</button>
  </form>
  <dl>
    @foreach ($plan['features'] as $name => $value)<div><dt>{{ $name }}</dt><dd>{{ $value }}</dd></div>@endforeach
    <div><dt>Renewal</dt><dd>{{ $yearly ? money($price).' a year' : 'Same price' }}</dd></div>
  </dl>
</article>
