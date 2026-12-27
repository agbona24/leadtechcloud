<section class="band lineup" id="plans">
  <h2 class="big">Hosting plans</h2>
  @if ($plans)
  <p class="lead">Every plan runs on the same platform with the same support. Pick the size that fits, and move up whenever you need to.</p>
  <div class="tiers" style="--rows:{{ max(array_map(fn ($p) => count($p['features']), $plans)) + 1 }}">
    @foreach ($plans as $plan)
    <x-plan-card :plan="$plan" :monthly="$catalog->monthly($plan)" :fit="$catalog->suits($plan)" :recommended="$plan['id'] === $suggested" :picture="min($loop->iteration, 4)" />
    @endforeach
  </div>
  <div class="fine">
    <p><b>Also in every plan:</b> website templates, a site builder, one-click apps, Dropbox backups, webmail with spam filters and a choice of server location.</p>
    <p>Prices are in {{ config('resellerspanel.currency') }}, before any tax. Plans renew each year at the price on the renewal date; the renewal shown is today's. Backups are kept for 30 days. Unlimited means no set limit for normal website use. <a href="{{ route('legal', 'terms-of-service') }}">Read the hosting terms</a></p>
  </div>
  @else
  <p class="empty">Our plans can't be shown right now. Please try again in a few minutes.</p>
  @endif
</section>
@if ($plans)
@php
  $offers = collect($plans)->map(fn ($p) => [
      '@type' => 'Product', 'name' => $p['name'].' hosting', 'description' => $catalog->suits($p).'. '.collect($p['features'])->map(fn ($v, $k) => "$k: $v")->implode(', ').'.',
      'image' => asset('img/og.jpg'), 'brand' => ['@type' => 'Brand', 'name' => config('app.name')],
      'offers' => ['@type' => 'Offer', 'price' => number_format(end($p['prices']), 2, '.', ''), 'priceCurrency' => config('resellerspanel.currency'), 'availability' => 'https://schema.org/InStock', 'url' => route('home').'#plan-'.$p['id']],
  ])->values()->all();
@endphp
@push('head')
<x-structured :data="$offers" />
@endpush
@endif
