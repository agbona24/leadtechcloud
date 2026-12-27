@extends('layout')
@section('header', 'over')
@section('title', 'Support')
@section('description', 'Technical support day and night, with a reply to every ticket within one hour.')
@section('content')
<x-page-hero title="Awake when you are" line="Technicians answer day and night, every day of the year. Every ticket gets a reply within one hour." wide="film/%s/d/030.webp" tall="film/%s/m/018.webp">
  @if (config('resellerspanel.control_panel_url'))<p class="next"><a class="btn" href="{{ config('resellerspanel.control_panel_url') }}">Sign in to open a ticket</a></p>@endif
</x-page-hero>
<section class="band">
  <h2 class="big">Three ways to get an answer</h2>
  <x-rows :items="[
    'Open a ticket' => 'Sign in to your control panel and send a ticket at any hour. This is the quickest route to a technician.',
    'Read the guides' => 'Each part of the control panel has a Help button with step-by-step articles for the page you are on.',
    'Watch a video' => 'Short videos in the control panel show you how each tool works.',
  ]" />
</section>
<section class="band">
  <h2 class="big">What we help with</h2>
  <x-rows :items="[
    'Cloud hosting' => 'Anything to do with your account and the free tools that come with it.',
    'Semi-dedicated servers' => 'The same help as cloud hosting. We look after the server itself.',
    'VPS' => 'The software installed when we set up your server: the operating system, the control panel and the server admin panel.',
    'Dedicated servers' => 'The software we install for you. Add managed services for monitoring, backups and help with other software.',
  ]" />
</section>
<section class="band">
  <div class="pledge"><x-seal kind="support" /><div><h2>Something not loading?</h2><p>See whether a server has a known problem on the <a href="https://www.properstatus.com">server status page</a>. For questions before you buy, <a href="{{ route('page', 'contact') }}">contact sales</a>.</p></div></div>
</section>
@endsection
