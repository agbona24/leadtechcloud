@props(['wide', 'tall' => null])
{{-- The same picture for the day and night themes. "%s" in the path becomes the theme.
     Lazy loading keeps the browser from fetching the hidden one. --}}
@foreach (['day', 'night'] as $theme)
<picture class="for-{{ $theme }}">@if ($tall)<source media="(max-aspect-ratio: 4/5)" srcset="{{ asset(sprintf($tall, $theme)) }}?v=3">@endif<img src="{{ asset(sprintf($wide, $theme)) }}?v=3" alt="" loading="lazy"></picture>
@endforeach
