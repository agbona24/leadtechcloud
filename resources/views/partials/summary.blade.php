<aside class="summary">
  <h2>Your order</h2>
  <dl>
    @if ($cart['plan'])
    <div><dt>{{ $cart['plan']['name'] }} hosting<small>{{ billing_period($cart['plan']['months']) }}</small></dt><dd>{{ money($cart['plan']['price']) }}</dd></div>
    @endif
    @if ($cart['host'])
    <div><dt>{{ $cart['host'] }}<small>Domain you already own</small></dt><dd>{{ money(0) }}</dd></div>
    @endif
    @foreach ($cart['domains'] as $d)
    <div><dt>{{ $d['name'] }}<small>{{ $d['type'] === 'transfer' ? 'Transfer' : 'Registration' }}, {{ billing_period($d['years'] * 12) }}@if ($d['plan_price']), price with hosting @endif</small></dt><dd>{{ money($d['price']) }}</dd></div>
    @if ($d['id_protect'])<div><dt>ID protection<small>{{ $d['name'] }}</small></dt><dd>{{ money($d['protect_price']) }}</dd></div>@endif
    @endforeach
    <div class="total"><dt>Total before tax</dt><dd>{{ money($cart['total']) }}</dd></div>
  </dl>
  <p class="small">The payment page shows the final amount, including any tax, before you pay.</p>
</aside>
