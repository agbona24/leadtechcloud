<form class="search" action="{{ route('domains') }}" method="get" role="search">
  <label class="sr" for="domain">Domain name</label>
  <input id="domain" name="domain" value="{{ $query ?? '' }}" placeholder="yourbusiness.com" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="255" required>
  <button class="btn sun">Search</button>
</form>
