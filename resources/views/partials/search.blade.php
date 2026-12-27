<form class="search" action="{{ route('domains') }}" method="get" role="search">
  <label class="sr" for="{{ $id ?? 'domain' }}">Domain name to search for</label>
  <input id="{{ $id ?? 'domain' }}" name="domain" value="{{ $query ?? '' }}" placeholder="yourbusiness.com" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="255" required>
  <button class="btn">Search</button>
</form>
