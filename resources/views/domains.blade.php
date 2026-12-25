@extends('layout')
@section('title', $query ? "Search results for $query" : 'Domain names')
@section('content')
<section class="band blue slim">
  <h1>{{ $query ? 'Domain search' : 'Find your domain name' }}</h1>
  @include('partials.search')
</section>
<section class="band">
  @if ($error)<p class="alert" role="alert">{{ $error }}</p>@endif
  @if ($results)
  <ul class="results">
    @foreach ($results as $r)
    @php($prices = $r['available'] ? $r['register'] : $r['transfer'])
    <li @class(['taken' => ! $r['available'], 'first' => $loop->first && $r['available']])>
      <div><b>{{ $r['name'] }}</b><span>{{ $r['available'] ? 'Available' : 'Already registered' }}</span></div>
      @if ($prices && ($r['available'] || $r['can_transfer']))
      <p>{{ money(reset($prices)) }}<small> for {{ billing_period(array_key_first($prices)) }}</small></p>
      @if ($cart->has($r['name']))
      <a class="btn ghost" href="{{ route('cart') }}">In basket</a>
      @else
      <form method="post" action="{{ route('cart.domain.add') }}">
        @csrf
        <input type="hidden" name="sld" value="{{ $r['sld'] }}"><input type="hidden" name="tld" value="{{ $r['tld'] }}">
        <input type="hidden" name="type" value="{{ $r['available'] ? 'register' : 'transfer' }}">
        <button @class(['btn', 'ghost' => ! $r['available']])>{{ $r['available'] ? 'Add to basket' : 'I own this, transfer it' }}</button>
      </form>
      @endif
      @endif
    </li>
    @endforeach
  </ul>
  @endif
  @if ($tlds && (! $results || $error))
  <h2>Extensions and prices</h2>
  <div class="scroll"><table>
    <thead><tr><th>Extension</th><th>Register</th><th>Transfer</th></tr></thead>
    <tbody>
    @foreach ($tlds as $tld => $t)
    <tr><th scope="row">.{{ $tld }}</th><td>{{ money(reset($t['register'])) }} <small>{{ billing_period(array_key_first($t['register'])) }}</small></td><td>@if ($t['can_transfer'] && $t['transfer']){{ money(reset($t['transfer'])) }}@else Not available @endif</td></tr>
    @endforeach
    </tbody>
  </table></div>
  @elseif (! $results && ! $error)
  <p class="empty">Domain search isn't available right now. Please try again in a few minutes.</p>
  @endif
</section>
@endsection
