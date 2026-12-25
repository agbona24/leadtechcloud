{{-- ResellersPanel's API terms require these details on every order page that uses its billing. --}}
@if ($company)
<section class="company">
  <h2>Who processes your payment</h2>
  <p>Payments are processed by {{ $company['name'] ?? '' }}, which will appear on your receipt.</p>
  <address>
    {{ collect(['name', 'address1', 'address2', 'city', 'state', 'zip', 'country'])->map(fn ($k) => $company[$k] ?? null)->filter()->implode(', ') }}
  </address>
  <ul>
    @foreach (['us_phones' => 'US', 'uk_phones' => 'UK', 'au_phones' => 'Australia'] as $key => $where)
      @foreach ((array) ($company[$key] ?? []) as $phone)<li>{{ $where }}: {{ $phone }}</li>@endforeach
    @endforeach
    @if ($email = $company['billing_email'] ?? $company['email'] ?? null)<li><a href="mailto:{{ $email }}">{{ $email }}</a></li>@endif
  </ul>
  <p><a href="{{ route('legal', 'terms-of-service') }}">Terms of service</a> &nbsp; <a href="{{ route('legal', 'refund-policy') }}">Cancellation and refund policy</a></p>
</section>
@endif
