@props(['data'])
{{-- Facts about the page for search engines. --}}
<script type="application/ld+json">{!! json_encode(array_is_list($data) ? ['@context' => 'https://schema.org', '@graph' => $data] : ['@context' => 'https://schema.org'] + $data, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) !!}</script>
