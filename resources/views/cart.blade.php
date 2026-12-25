@extends('layout')
@section('title', 'Basket')
@section('content')
<section class="band">
  <h1>Your basket</h1>
  @if (session('error'))<p class="alert" role="alert">{{ session('error') }}</p>@endif
  @if (! $cart['plan'] && ! $cart['domains'])
  <p class="empty">{{ $cart['problem'] }} <a href="{{ route('home') }}#plans">See hosting plans</a> or <a href="{{ route('domains') }}">search for a domain</a>.</p>
  @else
  <div class="split">
    <div>
      @if ($cart['plan'])
      <section class="item">
        <header><h2>{{ $cart['plan']['name'] }} hosting</h2>
          <form method="post" action="{{ route('cart.plan.remove') }}">@csrf @method('delete')<button class="link">Remove<span class="sr"> hosting plan</span></button></form></header>
        <form class="row" method="post" action="{{ route('cart.plan') }}">
          @csrf
          <input type="hidden" name="plan" value="{{ $cart['plan']['id'] }}">
          <div><label for="period">Pay for</label>
          <select id="period" name="period" data-submit>@foreach ($cart['plan']['prices'] as $m => $price)<option value="{{ $m }}" @selected($m === $cart['plan']['months'])>{{ billing_period($m) }}: {{ money($price) }}</option>@endforeach</select></div>
          <button class="btn ghost" data-nojs>Update</button>
        </form>
      </section>
      @endif

      @foreach ($cart['domains'] as $d)
      <section class="item">
        <header><h2>{{ $d['name'] }}</h2>
          <form method="post" action="{{ route('cart.domain.remove', $d['name']) }}">@csrf @method('delete')<button class="link">Remove<span class="sr"> {{ $d['name'] }}</span></button></form></header>
        <form class="row" method="post" action="{{ route('cart.domain.update', $d['name']) }}">
          @csrf @method('patch')
          <div><label for="years-{{ $loop->index }}">{{ $d['type'] === 'transfer' ? 'Transfer and renew for' : 'Register for' }}</label>
          <select id="years-{{ $loop->index }}" name="years" data-submit>@foreach ($d['prices'] as $m => $price)<option value="{{ intdiv($m, 12) }}" @selected(intdiv($m, 12) === $d['years'])>{{ billing_period($m) }}: {{ money($price) }}</option>@endforeach</select></div>
          @if ($d['needs_epp'])
          <div><label for="epp-{{ $loop->index }}">Transfer code</label><input id="epp-{{ $loop->index }}" name="epp" value="{{ $d['epp'] }}" autocomplete="off" data-submit><small>Your current registrar gives you this. It may be called an EPP or authorization code.</small></div>
          @endif
          @if ($d['can_protect'])
          <label class="check"><input type="checkbox" name="id_protect" value="1" @checked($d['id_protect']) data-submit> Hide my contact details from public records ({{ money($d['protect_price']) }})</label>
          @endif
          <button class="btn ghost" data-nojs>Update</button>
        </form>
      </section>
      @endforeach

      @if ($cart['plan'] && ! $cart['domains'])
      <section class="item">
        <h2>Which domain will you use?</h2>
        @if ($cart['host'])<p>Your website will use <b>{{ $cart['host'] }}</b>. You can change it below.</p>@endif
        <p>Get a new one, or transfer one from another company:</p>
        @include('partials.search')
        <form class="row" method="post" action="{{ route('cart.host') }}">
          @csrf
          <div><label for="host">Or use one you already own and keep it where it is</label>
          <input id="host" name="host" value="{{ old('host', $cart['host']) }}" autocapitalize="none" spellcheck="false" @error('host') aria-invalid="true" aria-describedby="host-e" @enderror>
          @error('host')<em id="host-e">{{ $message }}</em>@enderror</div>
          <button class="btn ghost">Use this domain</button>
        </form>
      </section>
      @elseif (! $cart['plan'])
      <p>Need a website too? <a href="{{ route('home') }}#plans">Add a hosting plan</a>.</p>
      @endif
    </div>
    <div>
      @include('partials.summary')
      @if ($cart['problem'])<p class="hint">{{ $cart['problem'] }}</p>@else<a class="btn wide" href="{{ route('checkout') }}">Continue to your details</a>@endif
    </div>
  </div>
  @endif
</section>
@endsection
