@props(['kind'])
@php
    [$top, $bottom, $ribbon, $label] = [
        'money' => ['GUARANTEE', 'GUARANTEE', '100% MONEY BACK', '30-day money-back guarantee'],
        'support' => ['24/7 SUPPORT', '1-HOUR REPLY', null, '24/7 support with a reply within 1 hour, guaranteed'],
        'uptime' => ['UPTIME GUARANTEE', 'UPTIME GUARANTEE', 'NETWORK UPTIME', '99.9% network uptime guarantee'],
        'service' => ['SERVICE GUARANTEES', 'SERVICE GUARANTEES', null, 'Service guarantees'],
    ][$kind];
    $points = collect(range(0, 47))->map(fn ($i) => sprintf('%.1f,%.1f', 120 + ($i % 2 ? 104 : 117) * cos($i * M_PI / 24), 120 + ($i % 2 ? 104 : 117) * sin($i * M_PI / 24)))->implode(' ');
    $id = "seal-$kind";
@endphp
<svg {{ $attributes->class('seal') }} viewBox="0 0 240 240" role="img" aria-label="{{ $label }}">
  <defs>
    <linearGradient id="{{ $id }}-a" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#fbd45a"/><stop offset=".35" stop-color="#c77d14"/><stop offset=".6" stop-color="#ffd968"/><stop offset="1" stop-color="#8f4d10"/></linearGradient>
    <linearGradient id="{{ $id }}-b" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#f0a413"/><stop offset=".5" stop-color="#ffe68a"/><stop offset="1" stop-color="#e2930c"/></linearGradient>
    <path id="{{ $id }}-t" d="M42.500 120a77.500 77.500 0 0 1 155 0"/><path id="{{ $id }}-u" d="M29 120a91 91 0 0 0 182 0"/>
  </defs>
  <polygon points="{{ $points }}" fill="url(#{{ $id }}-a)"/>
  <circle cx="120" cy="120" r="99" fill="#0b0b0d"/><circle cx="120" cy="120" r="69" fill="url(#{{ $id }}-b)"/>
  <g fill="#fff" font-size="{{ strlen($top) > 12 ? 15.500 : 19 }}" font-weight="800" letter-spacing="1" text-anchor="middle">
    <text><textPath href="#{{ $id }}-t" startOffset="50%">{{ $top }}</textPath></text>
    @if (! $ribbon)<text><textPath href="#{{ $id }}-u" startOffset="50%">{{ $bottom }}</textPath></text>@endif
    <path d="m35 111 2.700 5.600 6.100.8-4.500 4.200 1.100 6.100-5.400-3-5.400 3 1.100-6.100-4.500-4.200 6.100-.8zM205 111l2.700 5.600 6.100.8-4.500 4.200 1.100 6.100-5.400-3-5.400 3 1.100-6.100-4.500-4.200 6.100-.8z"/>
  </g>
  <g fill="#0b0b0d" text-anchor="middle" font-weight="900">
    @if ($kind === 'money')
    <text x="120" y="122" font-size="60" letter-spacing="-3">30</text><text x="120" y="147" font-size="24">DAYS</text>
    @elseif ($kind === 'uptime')
    <text x="120" y="135" font-size="46" letter-spacing="-2.500">99.9%</text>
    @elseif ($kind === 'support')
    <path d="M84 181c2-17 12-23 21-26v-9c-12-6-18-18-18-32 0-22 15-37 35-37 19 0 32 13 33 31l8 15c1 2 0 4-3 4h-5v11c0 7-4 11-11 11h-9v6c10 3 20 9 23 24a69 69 0 0 1-74 2z"/>
    <g fill="none" stroke="#ffe68a" stroke-width="6" stroke-linecap="round"><path d="M112 100c-1-15 4-24 12-27"/><path d="M113 122c4 14 16 18 28 17"/></g><rect x="102" y="97" width="20" height="28" rx="9" fill="#ffe68a"/><circle cx="145" cy="139" r="6" fill="#ffe68a"/>
    @else
    <path d="M75 118h23v47H75zM104 121c12-8 17-19 18-33 1-8 14-8 16 3 1 8-1 15-4 22h24c11 0 13 12 6 16 6 4 5 13-1 15 4 5 2 12-4 14 2 7-3 12-10 12h-26c-8 0-13-3-19-7z"/>
    @endif
  </g>
  @if ($ribbon)
  <g><path d="M6 170l22-4v34l-22 4 9-18zM234 170l-22-4v34l22 4-9-18z" fill="#9c0f18"/><path d="M16 160q104 26 208 0v34q-104 26-208 0z" fill="#d81f2a"/><path d="M16 165q104 26 208 0M16 189q104 26 208 0" fill="none" stroke="#f0666e"/>
    <path id="{{ $id }}-r" d="M16 183q104 26 208 0" fill="none"/><text fill="#fff" font-size="18.500" font-weight="800" text-anchor="middle"><textPath href="#{{ $id }}-r" startOffset="50%">{{ $ribbon }}</textPath></text></g>
  @endif
</svg>
