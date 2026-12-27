<section class="band blue names" id="domains">
  <div class="ask">
    <h2 class="big">Claim your name</h2>
    <div>
      <p>Type the name you want. You'll see at once which extensions are still available and what each one costs.</p>
      @include('partials.search', ['id' => 'domain-2'])
    </div>
  </div>
  @if ($popular)
  <ul class="tlds">
    @foreach ($popular as $t)
    @php $first = $t['with_plan_register'][12] ?? null; @endphp
    <li class="rise"><b>.{{ $t['tld'] }}</b>
      <p><strong>{{ money(reset($t['register'])) }}</strong> for {{ billing_period(array_key_first($t['register'])) }}
      @if ($first && $first < ($t['register'][12] ?? 0))<span>{{ money($first) }} the first year with hosting</span>@endif
      @if ($t['further_year'])<span>{{ money($t['further_year']) }} each further year</span>@endif</p>
    </li>
    @endforeach
  </ul>
  <ul class="notes">
    <li>Register for up to {{ intdiv(max(array_map(fn ($t) => array_key_last($t['register']), $popular)), 12) }} years at a time.</li>
    <li>Transfer a domain you already own. One year is added to it.</li>
    <li>Hide your contact details from public records, where the extension allows it.</li>
  </ul>
  <p><a href="{{ route('domains') }}">See prices for all {{ count($tlds) }} extensions</a></p>
  @endif
</section>
