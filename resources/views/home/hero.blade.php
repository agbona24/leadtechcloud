<section class="film" data-film="{{ asset('film') }}" data-frames="120,72">
  <div class="stage">
    <x-themed wide="film/%s/d/000.webp" tall="film/%s/m/000.webp" />
    <canvas aria-hidden="true"></canvas>
    <div class="shade"></div>
    <div class="chapter opening" data-from="0" data-to=".17">
      <h1><span><i>Everything you need to build,</i></span> <span><i>launch and grow online.</i></span></h1>
      <div>
        <div>
          @include('partials.search')
          @if ($popular)<ul class="quick" aria-label="Popular extensions, price for the first year">@foreach (array_slice($popular, 0, 4) as $t)<li>.{{ $t['tld'] }} <b>{{ money(reset($t['register'])) }}</b></li>@endforeach</ul>@endif
        </div>
        <div>
          <p>Register your perfect domain, host your website on reliable infrastructure and grow your online presence with hosting solutions designed for businesses of every size.</p>
          <p class="actions"><a class="btn" href="#plans">Explore Hosting Plans</a> <a class="btn ghost" href="#domains">Find Your Domain</a></p>
          @if ($plans)<p class="offer">Hosting from <b>{{ money(min(array_map($catalog->monthly(...), $plans))) }} a month</b>, billed yearly.@if ($trial) Free for the first {{ $trial }} days.@endif</p>@endif
        </div>
      </div>
    </div>
    <div class="chapter" data-from=".22" data-to=".4">
      <h2 class="big">Machines built to stay on</h2>
      <p>Websites, databases and email each run on their own servers, so a rush on one doesn't slow the rest.</p>
    </div>
    <div class="chapter" data-from=".44" data-to=".6">
      <h2 class="big">A home for any website</h2>
      <p>A bakery, a salon, a portfolio or a shop. Start from a free template or bring the site you have.</p>
    </div>
    @if ($datacenters)
    <div class="chapter far" data-from=".78" data-to="2">
      <h2 class="big">Close to your customers</h2>
      <p>Choose where your website lives when you order.</p>
      <ul class="cities">@foreach ($datacenters as $d)<li>{{ Str::after($d, '/') }}</li>@endforeach</ul>
    </div>
    @endif
  </div>
</section>
