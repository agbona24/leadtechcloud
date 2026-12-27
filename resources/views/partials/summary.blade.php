<aside class="summary">
  <h2>Your order</h2>
  <dl>
    @if ($cart['plan'])
    <div><dt>{{ $cart['plan']['name'] }}{{ $cart['plan']['type'] === 'hosting' ? ' hosting' : '' }}<small>{{ billing_period($cart['plan']['months']) }}</small></dt><dd>{{ money($cart['plan']['price']) }}</dd></div>
    @endif
    @if ($cart['server'])
    <div><dt>{{ $cart['server']['os_name'] }}<small>Control panel: {{ $cart['server']['panel_name'] }}</small></dt><dd>{{ money(0) }}</dd></div>
    @foreach ($cart['server']['lines'] as $line)<div><dt>{{ $line['name'] }}</dt><dd>{{ money($line['price']) }}</dd></div>@endforeach
    @endif
    @if ($cart['host'])
    <div><dt>{{ $cart['host'] }}<small>Domain you already own</small></dt><dd>{{ money(0) }}</dd></div>
    @endif
    @foreach ($cart['domains'] as $d)
    <div><dt>{{ $d['name'] }}<small>{{ $d['type'] === 'transfer' ? 'Transfer' : 'Registration' }}, {{ billing_period($d['years'] * 12) }}@if ($d['plan_price']), price with hosting @endif</small></dt><dd>{{ money($d['price']) }}</dd></div>
    @if ($d['id_protect'])<div><dt>ID protection<small>{{ $d['name'] }}</small></dt><dd>{{ money($d['protect_price']) }}</dd></div>@endif
    @endforeach
    @if ($cart['due_now'] < $cart['total'])
    <div class="total"><dt>Due today, before tax</dt><dd>{{ money($cart['due_now']) }}</dd></div>
    <div><dt>Due after your {{ $cart['plan']['trial_days'] }}-day free trial<small>Only if you keep the hosting</small></dt><dd>{{ money($cart['total'] - $cart['due_now']) }}</dd></div>
    @else
    <div class="total"><dt>Total before tax</dt><dd>{{ money($cart['total']) }}</dd></div>
    @endif
  </dl>
  <ul class="terms">
    @if (($cart['plan']['type'] ?? '') === 'hosting')<li>{{ $cart['plan']['name'] }} hosting renews every {{ $cart['plan']['months'] === 12 ? 'year' : billing_period($cart['plan']['months']) }}. At today's price that is {{ money($cart['plan']['price']) }}. Card and PayPal payments normally renew by themselves.</li>@endif
    @foreach (collect($cart['domains'])->whereNotNull('further_year') as $d)<li>{{ $d['name'] }} costs {{ money($d['further_year']) }} for each further year at today's price.</li>@endforeach
    @if (collect($cart['domains'])->contains('further_year', null))<li>Domains renew at the price on the renewal date.</li>@endif
    <li>Tax depends on your country and isn't in these prices. You see the final amount before you pay.</li>
  </ul>
  <div class="seals">@if (($cart['plan']['type'] ?? '') === 'hosting')<x-seal kind="money" />@endif<x-seal kind="uptime" /><x-seal kind="support" /></div>
</aside>
