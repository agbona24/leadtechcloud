@extends('layout')
@section('header', 'over')
@section('title', 'Website migration')
@section('description', 'We move your website, databases and email to Lead Tech Cloud for free.')
@section('content')
<x-page-hero title="We'll carry the boxes" line="Our administrators move your files, databases and email to us for free, within a certain limit." wide="tour/%s/d/034.webp" tall="tour/%s/m/023.webp">
  <p class="next"><a class="btn" href="{{ route('home') }}#plans">Choose a plan to start</a></p>
</x-page-hero>
<section class="band">
  <h2 class="big">How the move works</h2>
  <ol class="steps">
    <li><h3>Open an account</h3><p>Start with a free trial, so there is somewhere to move your site to.</p></li>
    <li><h3>Tell us what to move</h3><p>Send us your website's name and the login for your old hosting account.</p></li>
    <li><h3>We copy everything</h3><p>We aim to finish within 48 hours, or 24 for a small site. Yours stays online the whole time.</p></li>
    <li><h3>Check it, then switch</h3><p>Look over your site here. If it's right, update your domain's DNS settings.</p></li>
  </ol>
  <p class="next"><a class="btn" href="{{ route('home') }}#plans">Choose a plan</a></p>
</section>
<section class="band">
  <h2>Questions people ask</h2>
  <x-questions :items="[
    'Will my website go offline?' => 'No. It stays online with your old host while we copy it. Visitors only reach the new copy after you update your DNS settings.',
    'How long does it take?' => 'It depends on how big your site is, where it is hosted and how busy we are. We do our best to finish within 48 hours, and small sites can take less than 24.',
    'Does my old host need to do anything?' => 'No. We only need the login to your old control panel, and we never contact them.',
    'Can you move any website?' => 'We can move sites from any Linux host that gives us control panel and FTP access. We can\'t move sites made with closed website builders such as Wix or Jimdo.',
    'Is it safe to share my old login?' => 'You open an account with us first, and our privacy policy sets out how we handle sensitive details. Change your old password once the move is done.',
  ]" />
</section>
@endsection
