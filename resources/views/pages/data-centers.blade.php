@extends('layout')
@section('header', 'over')
@section('title', 'Data centers')
@section('description', 'Host your website in the United States, the United Kingdom, Finland, Bulgaria or Australia.')
@section('content')
<x-page-hero title="Closer means faster" line="Pick the location nearest your customers. Hosting plans cost the same in all of them." wide="film/%s/d/106.webp" tall="film/%s/m/064.webp" />
<section class="band places">
  @foreach ([
    ['Chicago', 'United States', 'Best for visitors in the USA, Canada and Latin America.', 'In downtown Chicago, with backup power and network connections.'],
    ['Coventry', 'United Kingdom', 'Best for visitors in the UK, the rest of Europe and Africa.', 'Hosts everything from personal blogs to online shops, plus VPS and dedicated servers.'],
    ['Pori', 'Finland', 'Best for visitors in Northern and Central Europe.', 'Built underground in a former military facility.'],
    ['Sofia', 'Bulgaria', 'Best for visitors in Eastern Europe, Greece and Turkey.', 'Sits where local and international networks meet.'],
    ['Sydney', 'Australia', 'Best for visitors in Australia, Oceania and Asia.', 'In the central business district, with strong connections across the region.'],
  ] as [$city, $country, $best, $about])
  <article class="rise"><h2 class="big">{{ $city }}</h2><div><h3>{{ $country }}</h3><p><b>{{ $best }}</b></p><p>{{ $about }}</p></div></article>
  @endforeach
</section>
<section class="band">
  <div class="pledge"><x-seal kind="uptime" /><div><h2>99.9% network uptime, everywhere</h2><p>Every location has our own internal network and hardware that defends against denial-of-service attacks. The uptime guarantee is the same in all five.</p>
  <p><a href="{{ route('legal', 'service-levels') }}">Read the service level guarantees</a></p></div></div>
</section>
@endsection
