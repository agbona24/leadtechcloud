@extends('layout')
@section('header', 'over')
@section('description', 'Cloud hosting and domain names. Search for a name, choose a plan and get your website online.')
@section('content')
@php($trial = collect($plans)->min('trial_days'))
<section class="film" data-film="{{ asset('film') }}">
  <div class="stage">
    <picture><source media="(max-aspect-ratio: 4/5)" srcset="{{ asset('film/m/000.webp') }}"><img src="{{ asset('film/d/000.webp') }}" alt="" fetchpriority="high"></picture>
    <canvas aria-hidden="true"></canvas>
    <div class="shade"></div>
    <div class="chapter opening" data-from="0" data-to=".17">
      <h1><span><i>Put your business</i></span> <span><i>on the web</i></span></h1>
      <div>
        @include('partials.search')
        <p>Find a name and choose a hosting plan.@if ($trial) Try the hosting free for {{ $trial }} days, with no payment needed.@endif</p>
      </div>
    </div>
    <div class="chapter" data-from=".21" data-to=".4">
      <h2 class="big">Safe while you sleep</h2>
      <p>Your files are backed up every day, and technical support answers around the clock.</p>
    </div>
    <div class="chapter" data-from=".45" data-to=".64">
      <h2 class="big">Build the site you pictured</h2>
      <p>Start from a free template, or install WordPress in one click.</p>
    </div>
    @if ($datacenters)
    <div class="chapter far" data-from=".8" data-to="2">
      <h2 class="big">Close to your customers</h2>
      <p>Choose where your website lives when you order.</p>
      <ul class="cities">@foreach ($datacenters as $d)<li>{{ Str::after($d, '/') }}</li>@endforeach</ul>
    </div>
    @endif
  </div>
</section>

<section class="band" id="plans">
  <h2 class="big">Choose your plan</h2>
  @if ($plans)
  <div class="plans">
    @foreach ($plans as $plan)
    <article>
      <div>
      <h3>{{ $plan['name'] }}</h3>
      <p class="price">@if (count($plan['prices']) > 1)<small>from</small> @endif{{ money($catalog->monthly($plan)) }} <small>a month</small></p>
      </div>
      <dl>@foreach ($plan['features'] as $name => $value)<div><dt>{{ $name }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
      <form method="post" action="{{ route('cart.plan') }}">
        @csrf
        <input type="hidden" name="plan" value="{{ $plan['id'] }}">
        @if (count($plan['prices']) === 1)
        <input type="hidden" name="period" value="{{ array_key_first($plan['prices']) }}">
        <p class="term">{{ money(reset($plan['prices'])) }} for {{ billing_period(array_key_first($plan['prices'])) }}@if ($plan['trial_days']), after your free trial @endif</p>
        @else
        <label for="period-{{ $plan['id'] }}">Pay for</label>
        <select id="period-{{ $plan['id'] }}" name="period">
          @foreach ($plan['prices'] as $months => $price)<option value="{{ $months }}" @selected($loop->last)>{{ billing_period($months) }}: {{ money($price) }}</option>@endforeach
        </select>
        @endif
        <button class="btn">{{ $plan['trial_days'] ? 'Try' : 'Choose' }} {{ $plan['name'] }}{{ $plan['trial_days'] ? ' free' : '' }}</button>
      </form>
    </article>
    @endforeach
  </div>
  @else
  <p class="empty">Our plans can't be shown right now. Please try again in a few minutes.</p>
  @endif
</section>

@if ($tlds)
<section class="band sunny">
  <h2 class="sr">Domain prices</h2>
  <ul class="tlds">
    @foreach (collect(['com', 'net', 'org', 'co.uk', 'us', 'io', 'co', 'info'])->filter(fn ($t) => isset($tlds[$t]))->take(6) as $t)
    @php($price = $tlds[$t]['register'])
    <li class="rise"><b>.{{ $t }}</b><span>{{ money(reset($price)) }}<small> for {{ billing_period(array_key_first($price)) }}</small></span></li>
    @endforeach
  </ul>
  <p><a href="{{ route('domains') }}">See all {{ count($tlds) }} extensions</a></p>
</section>
@endif

<section class="band extras">
  <h2 class="big">Included with every plan</h2>
  <ul>
    <li class="rise"><b>Daily backups</b>Browse them and restore your files yourself.</li>
    <li class="rise"><b>Free website migration</b>We move your existing website for you.</li>
    <li class="rise"><b>30-day money-back guarantee</b>On all cloud hosting plans.</li>
    <li class="rise"><b>Free SSL certificates</b>From Let's Encrypt, for secure visits.</li>
    <li class="rise"><b>1-click app installer</b>Set up WordPress and other apps.</li>
    <li class="rise"><b>24/7 technical support</b>With a one-hour response guarantee.</li>
  </ul>
</section>

@if ($original = config('resellerspanel.original_store_url'))
<section class="band" id="servers">
  <h2 class="big">Need more power?</h2>
  <ul class="servers">
    <li class="rise"><img src="{{ asset('img/semi.webp') }}" alt="" width="900" height="760" loading="lazy"><h3>Semi-dedicated</h3><p>More processing power for busy websites.</p><a href="{{ $original }}/semi-dedicated-hosting-service/">See semi-dedicated plans</a></li>
    <li class="rise"><img src="{{ asset('img/vps.webp') }}" alt="" width="900" height="760" loading="lazy"><h3>VPS</h3><p>Your own virtual server with full root access.</p><a href="{{ $original }}/vps-servers/">See VPS plans</a></li>
    <li class="rise"><img src="{{ asset('img/dedicated.webp') }}" alt="" width="900" height="760" loading="lazy"><h3>Dedicated</h3><p>A whole physical server for your business alone.</p><a href="{{ $original }}/linux-dedicated-service/">See dedicated servers</a></li>
  </ul>
</section>
@endif

<section class="band finale">
  <img src="{{ asset('film/end.webp') }}" alt="" loading="lazy">
  <div class="shade"></div>
  <h2 class="big">Your name.<br>Your site.<br>Online.</h2>
  <a class="btn" href="#plans">{{ $trial ? "Start your $trial-day free trial" : 'Choose a plan' }}</a>
</section>
@endsection
