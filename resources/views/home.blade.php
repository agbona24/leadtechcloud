@extends('layout')
@section('header', 'on-blue')
@section('description', 'Cloud hosting and domain names. Search for a name, choose a plan and get your website online.')
@section('content')
@php($trial = collect($plans)->min('trial_days'))
<section class="hero band">
  <div class="hero-text">
    <h1>Put your business on the web</h1>
    <p>Find a name and choose a hosting plan.@if ($trial) Try the hosting free for {{ $trial }} days, with no payment needed.@endif</p>
  </div>
  <div class="browser">
    <div class="bar"><i></i><i></i><i></i>@include('partials.search')</div>
    <svg viewBox="0 0 1000 330" preserveAspectRatio="xMidYMax slice" role="img" aria-label="Illustration of a small shop inside a browser window">
      <defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#ffe6d1"/><stop offset="1" stop-color="#fff7ee"/></linearGradient></defs>
      <path fill="url(#sky)" d="M0 0h1000v330H0z"/>
      <circle cx="815" cy="88" r="42" fill="#ffc83d"/>
      <path d="M0 236c120-50 210-34 320-4s230 12 340-22 230-24 340 14v106H0z" fill="#f4c9a4"/>
      <path d="M96 96a24 24 0 0 1 46-10 19 19 0 0 1 33 20 15 15 0 0 1-4 14H100a13 13 0 0 1-4-24z" fill="#fff"/>
      <path d="M0 292h1000v38H0z" fill="#3a2a26"/>
      <path d="M300 118h400v174H300z" fill="#fff"/><path d="M640 118h60v174h-60z" fill="#f1e4db"/>
      <path d="M330 70h340v48H330z" fill="#1b1413"/><path d="M620 70h50v48h-50z" fill="#000"/>
      <path d="M440 90h120v8H440z" fill="#fff"/>
      <path d="M284 118h432l22 50H262z" fill="#f78536"/>
      <path d="M338 118h54l-8 50h-60zM446 118h54v50h-58zM554 118h54l10 50h-60zM662 118h54l22 50h-60z" fill="#fff"/>
      <path d="M262 168h476v9H262z" fill="#b9571a"/>
      <path d="M328 196h190v72H328z" fill="#3a2a26"/><path d="M336 204h174v56H336z" fill="#ffe7a8"/>
      <path d="M350 260v-26h28v26zM392 260v-38h20v38zM426 260v-20h34v20zM474 260v-32h22v32z" fill="#1b1413"/>
      <path d="M560 192h72v100h-72z" fill="#3a2a26"/><path d="M568 200h56v92h-56z" fill="#f78536"/><circle cx="612" cy="248" r="4" fill="#ffc83d"/>
      <path d="M772 292v-58" stroke="#3a2a26" stroke-width="7"/><path d="M772 160c30 10 40 40 26 62s-42 22-54 0 0-54 28-62z" fill="#2f8f5b"/>
      <path d="M214 292v-30h34v30z" fill="#f78536"/><path d="M231 262c-24-8-24-32-14-40 8 10 12 16 14 26 2-14 8-22 18-28 8 14 4 34-18 42z" fill="#2f8f5b"/>
    </svg>
  </div>
</section>

<section class="band" id="plans">
  <h2>Hosting plans</h2>
  @if ($plans)
  <div class="plans">
    @foreach ($plans as $plan)
    <article>
      <h3>{{ $plan['name'] }}</h3>
      <p class="price">@if (count($plan['prices']) > 1)<small>from</small> @endif{{ money($catalog->monthly($plan)) }} <small>a month</small></p>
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
  <h2>Domain prices</h2>
  <ul class="tlds">
    @foreach (collect(['com', 'net', 'org', 'co.uk', 'us', 'io', 'co', 'info'])->filter(fn ($t) => isset($tlds[$t]))->take(6) as $t)
    @php($price = $tlds[$t]['register'])
    <li><b>.{{ $t }}</b><span>{{ money(reset($price)) }}<small> for {{ billing_period(array_key_first($price)) }}</small></span></li>
    @endforeach
  </ul>
  <p><a href="{{ route('domains') }}">See all {{ count($tlds) }} extensions</a></p>
</section>
@endif

<section class="band extras">
  <h2>Included with every hosting plan</h2>
  <ul>
    <li><b>Daily backups</b>Browse them and restore your files yourself.</li>
    <li><b>Free website migration</b>We move your existing website for you.</li>
    <li><b>30-day money-back guarantee</b>On all cloud hosting plans.</li>
    <li><b>Free SSL certificates</b>From Let's Encrypt, for secure visits.</li>
    <li><b>1-click app installer</b>Set up WordPress and other apps.</li>
    <li><b>24/7 technical support</b>With a one-hour response guarantee.</li>
  </ul>
  @if ($datacenters)
  <h3>Choose where your website lives</h3>
  <p>You pick a location when you order: {{ collect($datacenters)->map(fn ($d) => Str::before(Str::after($d, '/'), ','))->join(', ', ' or ') }}.</p>
  @endif
</section>

@if ($original = config('resellerspanel.original_store_url'))
<section class="band dark" id="servers">
  <h2>Need more power?</h2>
  <ul class="servers">
    <li><h3>Semi-dedicated</h3><p>More processing power for busy websites.</p><a href="{{ $original }}/semi-dedicated-hosting-service/">See semi-dedicated plans</a></li>
    <li><h3>VPS</h3><p>Your own virtual server with full root access.</p><a href="{{ $original }}/vps-servers/">See VPS plans</a></li>
    <li><h3>Dedicated</h3><p>A whole physical server for your business alone.</p><a href="{{ $original }}/linux-dedicated-service/">See dedicated servers</a></li>
  </ul>
</section>
@endif

<section class="band how">
  <h2>How it works</h2>
  <div>
    <section><h3>Pick a name</h3><p>Register a new domain, move one from another company, or keep using one you already own.</p></section>
    <section><h3>Choose a plan</h3><p>The basket shows every price before you give any details.</p></section>
    <section><h3>Create your account</h3><p>We email the login for your hosting control panel, where you build and manage your website.</p></section>
  </div>
</section>
@endsection
