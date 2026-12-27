<!DOCTYPE html>
<html lang="en" data-theme="day">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>
  // Set the theme before anything is drawn: the visitor's choice, or else their device's setting.
  (() => {
    let theme;
    try { theme = localStorage.getItem('theme'); } catch {}
    theme ||= matchMedia('(prefers-color-scheme: dark)').matches ? 'night' : 'day';
    document.documentElement.dataset.theme = theme;
    // Fetch the first picture of that theme straight away.
    const [wide, tall] = '@yield('first_picture')'.split(',');
    if (wide) [[wide, tall ? '(min-aspect-ratio: 4/5)' : 'all'], [tall, 'not all and (min-aspect-ratio: 4/5)']].forEach(([path, media]) => {
      if (path) document.head.append(Object.assign(document.createElement('link'), { rel: 'preload', as: 'image', href: path.replace('%s', theme), media, fetchPriority: 'high' }));
    });
  })();
</script>
@php
  $organization = ['@type' => 'Organization', 'name' => config('app.name'), 'url' => route('home'), 'logo' => asset('favicon.svg'), 'contactPoint' => [
      ['@type' => 'ContactPoint', 'contactType' => 'sales', 'telephone' => '+1-855-211-0932', 'areaServed' => 'US'],
      ['@type' => 'ContactPoint', 'contactType' => 'sales', 'telephone' => '+44-20-3695-1294', 'areaServed' => 'GB'],
  ]];
  $title = trim($__env->yieldContent('full_title')) ?: trim($__env->yieldContent('title')).' | '.config('app.name');
  $about = trim($__env->yieldContent('description', 'Web hosting, domain names and servers from Lead Tech Cloud.'));
  $private = request()->routeIs('cart', 'checkout*') || request()->filled('domain');
@endphp
<title>{!! $title !!}</title>
<meta name="description" content="{!! $about !!}">
@if ($private)<meta name="robots" content="noindex">
@else<link rel="canonical" href="{{ url()->current() }}">
@endif
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:title" content="{!! $title !!}">
<meta property="og:description" content="{!! $about !!}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ asset('img/og.jpg') }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#1866de">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="preload" href="{{ asset('fonts/schibsted-grotesk-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/store.css') }}?v={{ filemtime(public_path('css/store.css')) }}">
<x-structured :data="$organization" />
@stack('head')
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="top band @yield('header')">
  <a class="logo" href="{{ route('home') }}">
    <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M9 25a7 7 0 0 1-.6-14A9 9 0 0 1 25.500 13.500 6 6 0 0 1 24 25z" fill="var(--logo)"/><path d="M12 14v7h7" fill="none" stroke="var(--spark)" stroke-width="3"/></svg>
    {{ config('app.name') }}
  </a>
  @if (config('resellerspanel.demo'))<p class="tag" title="Orders are not sent anywhere">Preview</p>
  @elseif (config('resellerspanel.test_mode'))<p class="tag" title="Orders are not charged or set up">Test mode</p>@endif
  <button class="switch" type="button" data-theme-switch hidden aria-label="Night theme" aria-pressed="false">
    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.500"/><path d="M12 2.500v2.500M12 19v2.500M2.500 12H5M19 12h2.500M5.300 5.300l1.800 1.800M16.900 16.900l1.800 1.800M18.700 5.300l-1.800 1.800M7.100 16.900l-1.800 1.800"/></svg>
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19.500 14.500A8 8 0 0 1 9.500 4.500a8 8 0 1 0 10 10z"/></svg>
  </button>
  <nav id="menu" aria-label="Main" popover>
    <a href="{{ route('home') }}#plans">Hosting</a>
    <a href="{{ route('domains') }}">Domains</a>
    <a href="{{ route('home') }}#servers">Servers</a>
    <a href="{{ route('page', 'support') }}">Support</a>
    @if (config('resellerspanel.control_panel_url'))<a href="{{ config('resellerspanel.control_panel_url') }}">Sign In</a>@endif
  </nav>
  <a class="basket" href="{{ route('cart') }}" aria-label="Cart, {{ $cartCount }} {{ Str::plural('item', $cartCount) }}">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2.500l2.300 11h10l2.200-8H6.200"/><circle cx="9.500" cy="19" r="1.300"/><circle cx="16.500" cy="19" r="1.300"/></svg>
    <span>Cart</span><b>{{ $cartCount }}</b>
  </a>
  <button class="menu" type="button" popovertarget="menu" aria-label="Menu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h16M4 16h16"/></svg></button>
</header>
<main id="main">
@yield('content')
</main>
<footer class="foot band">
  <div>
    <p class="logo">{{ config('app.name') }}</p>
    <p>Sales: <a href="tel:+18552110932">+1 855 211 0932</a> (US)<br><a href="tel:+442036951294">+44 20 3695 1294</a> (UK)</p>
    @if (config('resellerspanel.demo'))<p>Preview of the new store. Orders are not sent anywhere.</p>@elseif (config('resellerspanel.test_mode'))<p>Test mode. Orders are not charged or set up.</p>@endif
    <p>&copy; {{ date('Y') }} {{ config('app.name') }}</p>
  </div>
  <nav aria-label="More">
    @foreach (\App\Http\Controllers\StoreController::SERVERS as $kind => $server)<a href="{{ route('servers', $kind) }}">{{ $server['title'] }}</a>@endforeach
    <a href="{{ route('page', 'about') }}">About us</a>
    <a href="{{ route('page', 'control-panel') }}">Control panel</a>
    <a href="{{ route('page', 'data-centers') }}">Data centers</a>
    <a href="{{ route('page', 'website-migration') }}">Website migration</a>
    <a href="{{ route('page', 'support') }}">Support</a>
    <a href="{{ route('page', 'contact') }}">Contact</a>
  </nav>
  <nav aria-label="Policies">
    @foreach (array_slice(\App\Store\Catalog::TERMS, 0, 8) as $slug => [, $title])
    <a href="{{ route('legal', $slug) }}">{{ $title }}</a>
    @endforeach
  </nav>
</footer>
<script src="{{ asset('js/store.js') }}?v={{ filemtime(public_path('js/store.js')) }}" defer></script>
</body>
</html>
