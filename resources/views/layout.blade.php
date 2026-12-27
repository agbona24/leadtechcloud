<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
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
    <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M9 25a7 7 0 0 1-.6-14A9 9 0 0 1 25.500 13.500 6 6 0 0 1 24 25z" fill="currentColor"/><path d="M12 14v7h7" fill="none" stroke="var(--brand)" stroke-width="3"/></svg>
    {{ config('app.name') }}
  </a>
  @if (config('resellerspanel.demo'))<p class="tag" title="Orders are not sent anywhere">Preview</p>
  @elseif (config('resellerspanel.test_mode'))<p class="tag" title="Orders are not charged or set up">Test mode</p>@endif
  <nav aria-label="Main">
    <a href="{{ route('home') }}#plans">Hosting</a>
    <a href="{{ route('domains') }}">Domains</a>
    @if (config('resellerspanel.original_store_url'))<a href="{{ route('home') }}#servers">Servers</a>@endif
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
    @if (config('resellerspanel.original_store_url'))<p><a href="{{ config('resellerspanel.original_store_url') }}/contacts/">Contact us</a></p>@endif
    @if (config('resellerspanel.demo'))<p>Preview of the new store. Orders are not sent anywhere.</p>@elseif (config('resellerspanel.test_mode'))<p>Test mode. Orders are not charged or set up.</p>@endif
    <p>&copy; {{ date('Y') }} {{ config('app.name') }}</p>
  </div>
  <nav aria-label="Policies">
    @foreach (\App\Store\Catalog::TERMS as $slug => [, $title])
    <a href="{{ route('legal', $slug) }}">{{ $title }}</a>
    @endforeach
  </nav>
</footer>
<script src="{{ asset('js/store.js') }}?v={{ filemtime(public_path('js/store.js')) }}" defer></script>
</body>
</html>
