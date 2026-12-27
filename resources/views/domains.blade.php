@extends('layout')
@section('title', $query ? "Search results for $query" : 'Domain names')
@section('description', 'Search for a domain name and see the price to register it, the price with hosting and what each further year costs.')
@section('content')
<section class="band aisle">
  <h1>{{ $query ? 'Domain search' : 'Find your domain name' }}</h1>
  @include('partials.search')
</section>
<section class="band">
  @if ($error)<p class="alert" role="alert">{{ $error }}</p>@endif
  @if ($results)
  <ul class="results">
    @foreach ($results as $r)
    @php $prices = $r['available'] ? $r['register'] : $r['transfer']; @endphp
    <li @class(['taken' => ! $r['available'], 'first' => $loop->first && $r['available']])>
      <div><b>{{ $r['name'] }}</b><span>{{ $r['available'] ? 'Available' : 'Already registered' }}</span></div>
      @if ($prices && ($r['available'] || $r['can_transfer']))
      <p>{{ money(reset($prices)) }}<small> for {{ billing_period(array_key_first($prices)) }}</small>
        @if ($r['available'])<small class="more">@if (($r['with_plan_register'][12] ?? INF) < ($r['register'][12] ?? 0)){{ money($r['with_plan_register'][12]) }} with hosting.@endif @if ($r['further_year']) Then {{ money($r['further_year']) }} a year.@endif</small>@else<small class="more">Adds a year to your domain.</small>@endif</p>
      @if ($cart->has($r['name']))
      <a class="btn ghost" href="{{ route('cart') }}">In your cart</a>
      @else
      <form method="post" action="{{ route('cart.domain.add') }}">
        @csrf
        <input type="hidden" name="sld" value="{{ $r['sld'] }}"><input type="hidden" name="tld" value="{{ $r['tld'] }}">
        <input type="hidden" name="type" value="{{ $r['available'] ? 'register' : 'transfer' }}">
        <button @class(['btn', 'ghost' => ! $r['available']])>{{ $r['available'] ? 'Add to cart' : 'I own this, transfer it' }}</button>
      </form>
      @endif
      @endif
    </li>
    @endforeach
  </ul>
  @endif
  @if ($tlds && (! $results || $error))
  <h2>Extensions and prices</h2>
  <p>Prices are in {{ config('resellerspanel.currency') }}, before any tax. Domains renew at the price on the renewal date; what a further year costs today is shown here.</p>
  @php $sorted = collect($popular)->keyBy('tld')->all() + $tlds; @endphp
  <div class="scroll" tabindex="0" role="region" aria-label="Domain prices"><table>
    <thead><tr><th>Extension</th><th>Register</th><th>First year with hosting</th><th>Each further year</th><th>Transfer</th></tr></thead>
    <tbody>
    @foreach ($sorted as $tld => $t)
    <tr><th scope="row">.{{ $tld }}</th><td>{{ money(reset($t['register'])) }} <small>{{ billing_period(array_key_first($t['register'])) }}</small></td><td>{{ isset($t['with_plan_register'][12]) ? money($t['with_plan_register'][12]) : 'Same price' }}</td><td>{{ $t['further_year'] ? money($t['further_year']) : 'Shown at renewal' }}</td><td>@if ($t['can_transfer'] && $t['transfer']){{ money(reset($t['transfer'])) }}@else Not available @endif</td></tr>
    @endforeach
    </tbody>
  </table></div>
  @elseif (! $results && ! $error)
  <p class="empty">Domain search isn't available right now. Please try again in a few minutes.</p>
  @endif
</section>
@endsection
