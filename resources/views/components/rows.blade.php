@props(['items'])
<dl {{ $attributes->class('rows') }}>
  @foreach ($items as $title => $text)<div><dt>{{ $title }}</dt><dd>{{ $text }}</dd></div>@endforeach
</dl>
