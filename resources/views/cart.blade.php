@extends('layout')
@section('title', 'Cart')
@section('content')
<section class="band">
  <h1>Your cart</h1>
  @if ($cart['plan'] || $cart['domains'])<x-path :at="0" />@endif
  @if (session('error'))<p class="alert" role="alert">{{ session('error') }}</p>@endif
  @if (session('notice'))<p class="notice" role="status">{{ session('notice') }}</p>@endif
  @if (! $cart['plan'] && ! $cart['domains'])
  <p class="empty">{{ $cart['problem'] }} <a href="{{ route('home') }}#plans">See hosting plans</a> or <a href="{{ route('domains') }}">search for a domain</a>.</p>
  @else
  <div class="split">
    <div>
      @if ($cart['plan'])
      <section class="item">
        <header><h2>{{ $cart['plan']['name'] }}{{ $cart['plan']['type'] === 'hosting' ? ' hosting' : '' }}</h2>
          <form method="post" action="{{ route('cart.plan.remove') }}">@csrf @method('delete')<button class="link">Remove<span class="sr"> {{ $cart['plan']['name'] }}</span></button></form></header>
        <form class="row" method="post" action="{{ route('cart.plan') }}">
          @csrf
          <input type="hidden" name="type" value="{{ $cart['plan']['type'] }}"><input type="hidden" name="plan" value="{{ $cart['plan']['id'] }}">
          <div><label for="period">Pay for</label>
          <select id="period" name="period" data-submit>@foreach ($cart['plan']['prices'] as $m => $price)<option value="{{ $m }}" @selected($m === $cart['plan']['months'])>{{ billing_period($m) }}: {{ money($price) }}</option>@endforeach</select></div>
          <button class="btn ghost" data-nojs>Update</button>
        </form>
        @if ($cart['plan']['type'] === 'hosting')<p class="small">{{ collect($cart['plan']['features'])->only('Websites', 'Storage', 'Email accounts')->map(fn ($v, $k) => "$k: ".Str::lower($v))->implode(', ') }}. Free SSL and daily backups included.</p>@endif
      </section>
      @endif

      @if ($server = $cart['server'])
      <section class="item">
        <h2>Set up your server</h2>
        <form class="row" method="post" action="{{ route('cart.server') }}">
          @csrf
          <div><label for="hostname">Server name</label>
            <input id="hostname" name="hostname" value="{{ old('hostname', $server['hostname']) }}" placeholder="server.mybusiness.com" autocapitalize="none" spellcheck="false" autocomplete="off" data-submit aria-describedby="hostname-note" @error('hostname') aria-invalid="true" @enderror>
            <span id="hostname-note">@error('hostname')<em>{{ $message }}</em>@else<small>A name on a domain you own or are ordering now.</small>@enderror</span></div>
          <div><label for="os">Operating system</label>
            <select id="os" name="os" data-submit>@foreach ($server['options']['oses'] as $image => $os)<option value="{{ $image }}" @selected($image === $server['os'])>{{ $os['name'] }}</option>@endforeach</select></div>
          @if ($server['panels'])
          <div><label for="panel">Control panel</label>
            <select id="panel" name="panel" data-submit><option value="0">None</option>
              @foreach ($server['panels'] as $id => $panel)<option value="{{ $id }}" @selected($id === $server['panel'])>{{ $panel['name'] }}: {{ $panel['monthly'] > 0 ? money($panel['monthly']).' a month' : 'free' }}</option>@endforeach</select></div>
          @else
          <p><small>Control panels aren't available with this system. You manage the server from the command line.</small></p>
          @endif
          @foreach ($server['options']['extras'] as $key => $extra)
          @if (! ($extra['code'] === 'backup' && in_array('Managed services', array_column($server['lines'], 'name'), true)))
          <label class="check"><input type="checkbox" name="extras[]" value="{{ $key }}" @checked(in_array($key, $server['extras'])) data-submit> <span>{{ $extra['name'] }} ({{ money($extra['price']) }} {{ $extra['once'] ? 'once' : 'a month' }})<small>{{ $extra['about'] }}</small></span></label>
          @endif
          @endforeach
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

      @if ($cart['plan'] && ! $cart['server'] && ! $cart['domains'])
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
      @elseif ($cart['server'] && ! $cart['domains'])
      <p>Need a domain too? <a href="{{ route('domains') }}">Search for a name</a>.</p>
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
