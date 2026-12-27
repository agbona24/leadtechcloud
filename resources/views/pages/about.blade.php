@extends('layout')
@section('header', 'over')
@section('title', 'About us')
@section('description', 'Lead Tech Cloud is built on three things: our cloud platform, our control panel and round-the-clock support.')
@section('content')
<x-page-hero title="Hosting you can stop thinking about" line="You have a business to run. We look after the servers, so you can look after your website." wide="film/%s/d/000.webp" tall="film/%s/m/000.webp" />
<section class="band">
  <h2 class="big">Built on three things</h2>
  <x-rows :items="[
    'Our cloud platform' => 'Websites, databases, email and other services each run on their own machines, so a rush on one doesn\'t slow the rest. When we need more power, we add more machines.',
    'Our control panel' => 'We wanted one place to manage websites, domains and billing. The same panel works with cloud hosting, semi-dedicated servers, VPS and dedicated servers.',
    'Our support team' => 'Write to us at midnight on New Year\'s Eve and a technician will be there. Every ticket gets a reply within one hour.',
  ]" />
  <p class="next"><a href="{{ route('page', 'control-panel') }}">Explore the control panel</a></p>
</section>
<section class="band">
  <h2 class="big">What's under your website</h2>
  <x-rows :items="[
    'NVMe drives' => 'Every hosting server uses NVMe storage, which reads and writes much faster than older drives.',
    'ZFS storage' => 'It checks your data for damage and compresses it, which helps pages load quickly.',
    'Hardened Linux' => 'Our servers run a customised, security-enhanced version of Linux behind a firewall.',
    'Five locations' => 'Choose the United States, the United Kingdom, Finland, Bulgaria or Australia.',
  ]" />
</section>
@include('partials.guarantees')
@endsection
