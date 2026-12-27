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
    document.documentElement.dataset.theme = theme || (matchMedia('(prefers-color-scheme: dark)').matches ? 'night' : 'day');
  })();
</script>
<title>@hasSection('title')@yield('title') | @endif{{ config('app.name') }}</title>
<meta name="description" content="@yield('description', 'Web hosting and domain names in one place.')">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="preload" href="{{ asset('fonts/schibsted-grotesk-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/store.css') }}?v={{ filemtime(public_path('css/store.css')) }}">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="top band @yield('header')">
  <a class="logo" href="{{ route('home') }}">
    <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M9 25a7 7 0 0 1-.6-14A9 9 0 0 1 25.500 13.500 6 6 0 0 1 24 25z" fill="var(--logo)"/><path d="M12 14v7h7" fill="none" stroke="var(--brand)" stroke-width="3"/></svg>
    {{ config('app.name') }}
  </a>
  @if (config('resellerspanel.demo'))<p class="tag" title="Orders are not sent anywhere">Preview</p>
  @elseif (config('resellerspanel.test_mode'))<p class="tag" title="Orders are not charged or set up">Test mode</p>@endif
  <button class="switch" type="button" data-theme-switch hidden aria-label="Night theme" aria-pressed="false">
    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.500"/><path d="M12 2.500v2.500M12 19v2.500M2.500 12H5M19 12h2.500M5.300 5.300l1.800 1.800M16.900 16.900l1.800 1.800M18.700 5.300l-1.800 1.800M7.100 16.900l-1.800 1.800"/></svg>
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19.500 14.500A8 8 0 0 1 9.500 4.500a8 8 0 1 0 10 10z"/></svg>
  </button>
  <nav aria-label="Main">
    <a href="{{ route('home') }}#plans">Hosting</a>
    <a href="{{ route('domains') }}">Domains</a>
    <a href="{{ route('home') }}#servers">Servers</a>
    <a class="roomy" href="{{ route('page', 'control-panel') }}">Control panel</a>
    <a class="roomy" href="{{ route('page', 'support') }}">Support</a>
    @if (config('resellerspanel.control_panel_url'))<a href="{{ config('resellerspanel.control_panel_url') }}">Sign in</a>@endif
    <a class="basket" href="{{ route('cart') }}">Basket @if ($cartCount)<b>{{ $cartCount }}</b>@endif</a>
  </nav>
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
