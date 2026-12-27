@extends('layout')
@section('header', 'over')
@section('title', $title)
@section('description', $line)
@section('content')
<section class="hero solo">
  <x-themed :wide="'img/%s/'.$image.'-hero.webp'" />
  <div class="shade"></div>
  <div class="band"><h1 class="big">{{ $title }}</h1><p>{{ $line }}</p></div>
</section>
@forelse ($groups as $type => $plans)
<section class="band">
  @if (count($groups) > 1)<h2>{{ $type === 'kvm' ? 'KVM: Linux or FreeBSD' : 'OpenVZ: Linux, with managed plans' }}</h2>@endif
  @if ($locations[$type])<p>{{ $type === 'dedicated' ? 'In stock now in' : 'Available in' }} {{ collect($locations[$type])->map(fn ($d) => Str::after($d, '/'))->join('; ', ' and ') }}.</p>@endif
  <div class="plans">
    @foreach ($plans as $plan)
    @php($months = array_key_first($plan['prices']))
    <article>
      <div><h3>{{ $plan['name'] }}</h3><p class="price">{{ money($plan['prices'][$months] / $months) }}<small> a month</small></p></div>
      <dl>@foreach ($plan['features'] as $name => $value)<div><dt>{{ $name }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
      <form method="post" action="{{ route('cart.plan') }}">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="plan" value="{{ $plan['id'] }}">
        @if (count($plan['prices']) === 1)<input type="hidden" name="period" value="{{ $months }}">@else
        <label for="period-{{ $plan['id'] }}">Pay for</label>
        <select id="period-{{ $plan['id'] }}" name="period">@foreach ($plan['prices'] as $m => $price)<option value="{{ $m }}">{{ billing_period($m) }}: {{ money($price) }}</option>@endforeach</select>
        @endif
        <button class="btn">{{ $plan['trial_days'] ? "Try {$plan['trial_days']} days free" : 'Choose' }}<span class="sr"> {{ $plan['name'] }}</span></button>
      </form>
    </article>
    @endforeach
  </div>
</section>
@empty
<section class="band"><p class="empty">None are available right now. <a href="{{ route('home') }}#plans">See our hosting plans</a>.</p></section>
@endforelse
@include("servers-info.$kind")
<section class="band">
  <div class="pledge"><x-seal kind="uptime" /><x-seal kind="support" /><div><h2>Guaranteed, day and night</h2><p>You get 99.9% network uptime and a reply to every support ticket within one hour. <a href="{{ route('legal', 'service-levels') }}">Read the guarantees</a></p></div></div>
</section>
<section class="band others">
  <h2>Other ways to host</h2>
  <p><a href="{{ route('home') }}#plans">Cloud hosting</a>@foreach (\App\Http\Controllers\StoreController::SERVERS as $slug => $s)@if ($slug !== $kind)<a href="{{ route('servers', $slug) }}">{{ $s['title'] }}</a>@endif @endforeach</p>
</section>
@endsection
