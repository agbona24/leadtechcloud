@if ($servers)
<section class="band" id="servers">
  <h2 class="big">Need more power?</h2>
  <p class="lead">When a website outgrows shared hosting, give it its own resources. You can keep the same control panel.</p>
  <ul class="servers">
    @foreach ($servers as $kind => $server)
    <li><a href="{{ route('servers', $kind) }}"><img src="{{ asset("img/{$server['image']}.webp?v=3") }}" alt="" width="900" height="760" loading="lazy"><h3>{{ $server['title'] }}</h3><p>{{ $server['line'] }}</p><p class="price"><small>From</small> {{ money($server['from']) }}<small> a month</small></p><span class="go">Compare {{ $kind === 'vps' ? 'VPS plans' : Str::lower($server['title']) }}</span></a></li>
    @endforeach
  </ul>
</section>
@endif
