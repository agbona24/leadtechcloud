@extends('layout')
@section('header', 'on-blue')
@section('description', 'Search for a domain name, choose a web hosting plan and get your website online.')
@section('content')
<section class="hero band">
  <div class="hero-text">
    <h1>Put your business on the web</h1>
    <p>Find a name, choose a hosting plan and pay once for both.</p>
  </div>
  <div class="browser">
    <div class="bar"><i></i><i></i><i></i>@include('partials.search')</div>
    <svg viewBox="0 0 1000 330" preserveAspectRatio="xMidYMax slice" role="img" aria-label="Illustration of a small shop inside a browser window">
      <defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#cfe0ff"/><stop offset="1" stop-color="#fff1cf"/></linearGradient></defs>
      <path fill="url(#sky)" d="M0 0h1000v330H0z"/>
      <circle cx="815" cy="88" r="42" fill="#ffc83d"/>
      <path d="M0 236c120-50 210-34 320-4s230 12 340-22 230-24 340 14v106H0z" fill="#a9c0ff"/>
      <path d="M96 96a24 24 0 0 1 46-10 19 19 0 0 1 33 20 15 15 0 0 1-4 14H100a13 13 0 0 1-4-24z" fill="#fff"/>
      <path d="M0 292h1000v38H0z" fill="#10132b"/>
      <path d="M300 118h400v174H300z" fill="#fff"/><path d="M640 118h60v174h-60z" fill="#e3e8ff"/>
      <path d="M330 70h340v48H330z" fill="#2340ff"/><path d="M620 70h50v48h-50z" fill="#182dc0"/>
      <path d="M440 90h120v8H440z" fill="#fff"/>
      <path d="M284 118h432l22 50H262z" fill="#ff6a4d"/>
      <path d="M338 118h54l-8 50h-60zM446 118h54v50h-58zM554 118h54l10 50h-60zM662 118h54l22 50h-60z" fill="#fff"/>
      <path d="M262 168h476v9H262z" fill="#c94831"/>
      <path d="M328 196h190v72H328z" fill="#10132b"/><path d="M336 204h174v56H336z" fill="#ffe7a8"/>
      <path d="M350 260v-26h28v26zM392 260v-38h20v38zM426 260v-20h34v20zM474 260v-32h22v32z" fill="#2340ff"/>
      <path d="M560 192h72v100h-72z" fill="#10132b"/><path d="M568 200h56v92h-56z" fill="#5b72ff"/><circle cx="612" cy="248" r="4" fill="#ffc83d"/>
      <path d="M772 292v-58" stroke="#10132b" stroke-width="7"/><path d="M772 160c30 10 40 40 26 62s-42 22-54 0 0-54 28-62z" fill="#2f8f5b"/>
      <path d="M214 292v-30h34v30z" fill="#ff6a4d"/><path d="M231 262c-24-8-24-32-14-40 8 10 12 16 14 26 2-14 8-22 18-28 8 14 4 34-18 42z" fill="#2f8f5b"/>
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
      <p class="price"><small>from</small> {{ money($catalog->monthly($plan)) }} <small>a month</small></p>
      <dl>@foreach ($plan['features'] as $name => $value)<div><dt>{{ $name }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
      <form method="post" action="{{ route('cart.plan') }}">
        @csrf
        <input type="hidden" name="plan" value="{{ $plan['id'] }}">
        <label for="period-{{ $plan['id'] }}">Pay for</label>
        <select id="period-{{ $plan['id'] }}" name="period">
          @foreach ($plan['prices'] as $months => $price)<option value="{{ $months }}" @selected($loop->last)>{{ billing_period($months) }}: {{ money($price) }}</option>@endforeach
        </select>
        <button class="btn">Choose {{ $plan['name'] }}</button>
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

<section class="band how">
  <h2>How it works</h2>
  <div>
    <section><h3>Pick a name</h3><p>Register a new domain, move one from another company, or keep using one you already own.</p></section>
    <section><h3>Choose a plan</h3><p>Pay by the month or for longer. The basket shows every price before you give any details.</p></section>
    <section><h3>Pay and log in</h3><p>After payment you receive an email with the login for your hosting control panel.</p></section>
  </div>
</section>
@endsection
