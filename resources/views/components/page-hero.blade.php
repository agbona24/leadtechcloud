@props(['title', 'line', 'wide', 'tall' => null])
<section class="hero">
  <x-themed :wide="$wide" :tall="$tall" />
  <div class="shade"></div>
  <div class="band"><h1 class="big">{{ $title }}</h1><p>{{ $line }}</p>{{ $slot }}</div>
</section>
