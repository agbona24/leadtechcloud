@extends('layout')
@section('title', 'Your details')
@php($value = fn ($k) => old($k, $customer[$k] ?? ''))
@section('content')
<section class="band">
  <h1>Your details</h1>
  <x-path :at="1" />
  @if ($errors->any())<p class="alert" role="alert">Some details need fixing. They are marked below.</p>@endif
  <div class="split">
    <form class="fields" method="post" action="{{ route('checkout.save') }}">
      @csrf
      <fieldset>
        <legend>Contact</legend>
        <x-field name="firstname" label="First name" :value="$value('firstname')" autocomplete="given-name" required />
        <x-field name="lastname" label="Last name" :value="$value('lastname')" autocomplete="family-name" required />
        <x-field name="email" type="email" label="Email" :value="$value('email')" autocomplete="email" hint="Your hosting login is sent here." required />
        <x-field name="phone" type="tel" label="Phone, with country code" :value="$value('phone')" autocomplete="tel" required />
      </fieldset>
      <fieldset>
        <legend>Address</legend>
        <div><label for="country">Country</label>
          <select id="country" name="country" autocomplete="country" required @error('country') aria-invalid="true" @enderror>
            <option value="">Choose a country</option>
            @foreach ($countries as $code => $c)<option value="{{ $code }}" @selected($value('country') === $code)>{{ $c['name'] }}</option>@endforeach
          </select>@error('country')<em>{{ $message }}</em>@enderror</div>
        <x-field name="address1" label="Street address" :value="$value('address1')" autocomplete="address-line1" required />
        <x-field name="address2" label="Apartment or suite (optional)" :value="$value('address2')" autocomplete="address-line2" />
        <x-field name="city" label="City" :value="$value('city')" autocomplete="address-level2" required />
        <x-field name="state" label="State, province or region" :value="$value('state')" autocomplete="address-level1" hint="For US addresses, use the two-letter code." required />
        <x-field name="zip" label="Postal code" :value="$value('zip')" autocomplete="postal-code" required />
      </fieldset>
      <fieldset>
        <legend>Business (optional)</legend>
        <label class="check"><input type="checkbox" name="is_business" value="1" @checked($value('is_business'))> I'm buying for a business</label>
        <x-field name="company_name" label="Company name" :value="$value('company_name')" autocomplete="organization" />
        <x-field name="vat_number" label="VAT number" :value="$value('vat_number')" />
        @if ($cart['domains'])
        <label class="check"><input type="checkbox" name="company_owns_domains" value="1" @checked($value('company_owns_domains'))> Make the company the legal owner of the domains in this order</label>
        @endif
      </fieldset>
      @foreach (array_values($cart['domains']) as $i => $d)
        @if ($d['attributes'])
        <fieldset>
          <legend>Registry questions for {{ $d['name'] }}</legend>
          @foreach ($d['attributes'] as $key => $f)
          @php($id = "extra-$i-$key")
          @php($current = old("extra.$i.$key", $customer['extra_attributes'][$d['name']][$key] ?? ''))
          @php($options = ($f['type'] ?? '') === 'country' ? $countries : null)
          <div>
            @if (($f['type'] ?? '') === 'agree')
              @foreach ($f['options'] ?? [] as $o)<label class="check"><input type="checkbox" name="extra[{{ $i }}][{{ $key }}]" value="{{ $o['key'] }}" @checked($current === (string) $o['key'])> {{ strip_tags($o['name']) }}</label>@endforeach
            @else
              <label for="{{ $id }}">{{ strip_tags($f['name'] ?? $key) }}@if (empty($f['required'])) (if it applies)@endif</label>
              @if (in_array($f['type'] ?? '', ['select', 'country'], true))
              <select id="{{ $id }}" name="extra[{{ $i }}][{{ $key }}]"><option value="">Choose</option>
                @if ($options)@foreach ($options as $code => $c)<option value="{{ $code }}" @selected($current === $code)>{{ $c['name'] }}</option>@endforeach
                @else @foreach ($f['options'] ?? [] as $o)<option value="{{ $o['key'] }}" @selected($current === (string) $o['key'])>{{ strip_tags($o['name']) }}</option>@endforeach @endif
              </select>
              @else
              <input id="{{ $id }}" name="extra[{{ $i }}][{{ $key }}]" value="{{ $current }}" maxlength="255">
              @endif
            @endif
            @error("extra.$i.$key")<em>{{ $message }}</em>@enderror
          </div>
          @endforeach
        </fieldset>
        @endif
      @endforeach
      <fieldset>
        <legend>{{ $cart['server'] ? 'Server account' : 'Hosting account' }}</legend>
        <x-field name="username" label="Username" :value="$value('username')" autocapitalize="none" spellcheck="false" autocomplete="off" maxlength="12" hint="4 to 12 letters and numbers. You use it to log in." required />
        @if ($datacenters)
        <div><label for="datacenter">Server location</label><select id="datacenter" name="datacenter">@foreach ($datacenters as $k => $label)<option value="{{ $k }}" @selected($value('datacenter') === (string) $k)>{{ $label }}</option>@endforeach</select>@error('datacenter')<em>{{ $message }}</em>@enderror
        <small>Your details are stored in the location you choose.</small></div>
        @endif
      </fieldset>
      <button class="btn">Review your order</button>
    </form>
    <div>@include('partials.summary')</div>
  </div>
  @include('partials.company')
</section>
@endsection
