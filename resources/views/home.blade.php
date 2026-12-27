@extends('layout')
@section('header', 'over')
@section('description', 'Cloud hosting and domain names. Search for a name, choose a plan and get your website online.')
@section('content')
@php($trial = collect($plans)->min('trial_days'))
<section class="film" data-film="{{ asset('film') }}" data-frames="120,72">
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
    <div class="chapter" data-from=".44" data-to=".59">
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

<section class="band lineup" id="plans">
  <h2 class="big">Choose your plan</h2>
  @if ($plans)
  <div class="tiers">
    @foreach ($plans as $plan)
    <article @class(['pick' => $plan['id'] === $suggested])>
      <img src="{{ asset('img/plan-'.min($loop->iteration, 4).'.webp') }}" alt="" width="900" height="1000" loading="lazy">
      <h3>{{ $plan['name'] }}</h3>
      <p class="price">{{ money($catalog->monthly($plan)) }}<small> a month</small></p>
      <p class="fit">@if ($plan['id'] === $suggested)<b>Our suggestion.</b> @endif{{ $catalog->suits($plan) }}</p>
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
        <button @class(['btn', 'ghost' => $plan['id'] !== $suggested])>{{ $plan['trial_days'] ? 'Try' : 'Choose' }} {{ $plan['name'] }}{{ $plan['trial_days'] ? ' free' : '' }}</button>
      </form>
      <dl>@foreach ($plan['features'] as $name => $value)<div><dt>{{ $name }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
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

<section class="film tour" data-film="{{ asset('tour') }}" data-frames="96,64" aria-labelledby="included">
  <h2 class="sr" id="included">Included with every plan</h2>
  <div class="stage">
    <picture><source media="(max-aspect-ratio: 4/5)" srcset="{{ asset('tour/m/012.webp') }}"><img src="{{ asset('tour/d/018.webp') }}" alt="" loading="lazy"></picture>
    <canvas aria-hidden="true"></canvas>
    <div class="shade"></div>
    <div class="chapter" data-from="-1" data-to=".22">
      <h3 class="big">Broken site? Bring it back.</h3>
      <p>Every plan has daily backups. Browse them and restore your files yourself.</p>
    </div>
    <div class="chapter" data-from=".27" data-to=".46">
      <h3 class="big">We move your site for you</h3>
      <p>Already hosted somewhere else? Moving your website here is free.</p>
    </div>
    <div class="chapter" data-from=".52" data-to=".71">
      <h3 class="big">Locked, for free</h3>
      <p>SSL certificates from Let's Encrypt keep visits to your site private.</p>
    </div>
    <div class="chapter" data-from=".77" data-to="2">
      <h3 class="big">Add an app in one click</h3>
      <p>Install a shop, a blog or a booking calendar from your control panel.</p>
    </div>
  </div>
</section>

<section class="band promises">
  <p class="rise"><b>30 days</b>to get your money back on any cloud hosting plan.</p>
  <p class="rise"><b>1 hour</b>is the longest you wait for technical support to answer, day or night.</p>
</section>

@if ($servers)
<section class="band" id="servers">
  <h2 class="big">Need more power?</h2>
  <ul class="servers">
    @foreach ($servers as $kind => $server)
    <li class="rise"><a href="{{ route('servers', $kind) }}"><img src="{{ asset("img/{$server['image']}.webp") }}" alt="" width="900" height="760" loading="lazy"><h3>{{ $server['title'] }}</h3><p>{{ $server['line'] }}</p><p class="price"><small>From</small> {{ money($server['from']) }}<small> a month</small></p></a></li>
    @endforeach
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
