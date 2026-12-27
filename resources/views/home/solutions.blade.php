@if ($plans)
<section class="band" id="solutions">
  <h2 class="big">What are you building?</h2>
  <ul class="solutions">
    @foreach (config('store.solutions') as $s)
    @php $plan = $plans[$s['plan']] ?? $plans[$suggested] ?? reset($plans); @endphp
    <li><a href="#plan-{{ $plan['id'] }}">
      <img src="{{ asset("img/{$s['image']}.webp?v=3") }}" alt="" width="860" height="660" loading="lazy">
      <div><h3>{{ $s['title'] }}</h3><p>{{ $s['text'] }}</p><span class="go">See {{ $plan['name'] }}, {{ money($catalog->monthly($plan)) }} a month</span></div>
    </a></li>
    @endforeach
  </ul>
</section>
@endif
