@extends('layout')
@section('header', 'over')
@section('title', 'Control panel')
@section('description', 'Websites, domains, email, files, databases and billing in one control panel, free with every plan.')
@section('content')
<x-page-hero title="One place to run it all" line="Your websites, domains, email and billing share one control panel. It's free with every plan." wide="tour/%s/d/090.webp" tall="tour/%s/m/060.webp" />
<section class="band">
  <h2 class="big">Do it yourself, without the manual</h2>
  <x-rows :items="[
    'Files' => 'Drag files from your computer into the browser and they upload over a secure connection. Rename, edit, compress or password-protect them with a right-click. You don\'t need FTP software.',
    'Domains' => 'Manage every domain together. Change name servers and contact details, set DNS records, redirect a name, or park one until its website is ready.',
    'Email' => 'Create mailboxes, forward messages, set up automatic replies and filter spam. Read your mail anywhere with webmail, or set up Outlook, Thunderbird or Mac Mail with a ready-made file.',
    'Databases' => 'Create a MySQL or PostgreSQL database in seconds, manage it with phpMyAdmin or phpPgAdmin, and back it up in one click.',
    'Statistics' => 'See how many people visit, where they come from and what they searched for. Check traffic, server load and error logs too.',
    'Billing and support' => 'Pay, renew, upgrade and ask for help from the same screen. There is no second billing login.',
  ]" />
</section>
<section class="band blue">
  <h2 class="big">Start a site today</h2>
  <x-rows :items="[
    'More than 40 apps' => 'Install WordPress, Joomla and other popular apps in one click. The panel sets up the database and keeps a list of what you installed.',
    'Site builder' => 'Build a personal or business website without writing code. Follow the steps, then add your pictures and videos.',
    'Free templates' => 'Pick a design, choose where it goes, and change it to suit you.',
    'Frameworks' => 'Developers can add a PHP framework with the framework installer.',
  ]" />
</section>
<section class="band">
  <h2 class="big">Make it faster and safer</h2>
  <x-rows :items="[
    'Website accelerators' => 'Turn on Memcached, Varnish or Node.js to speed up busy sites. No changes to your code are needed to begin.',
    'ModSecurity firewall' => 'It filters attacks on your website and is on from the moment you host with us.',
    'Backups' => 'We back up your files every day. You can also make your own copy, or send backups to your Dropbox account.',
    'SSL certificates' => 'Protect the details your customers type in. Certificates install themselves once they are issued.',
    'Marketing tools' => 'Create a sitemap for search engines, show a news feed, or send visitors to the right page for their country.',
  ]" />
</section>
<section class="band">
  <h2 class="big">How it compares with cPanel</h2>
  <div class="scroll"><table>
    <thead><tr><th></th><th scope="col">Our control panel</th><th scope="col">cPanel</th></tr></thead>
    <tbody>
      <tr><th scope="row">Domains and billing</th><td>In the same panel as your websites</td><td>Usually a separate login</td></tr>
      <tr><th scope="row">Several websites</th><td>Each has its own folder at the top level</td><td>Extra sites often sit inside the main site's folder</td></tr>
      <tr><th scope="row">Price on a VPS</th><td>Free</td><td>A monthly licence fee</td></tr>
    </tbody>
  </table></div>
  <p class="next"><a class="btn" href="{{ route('home') }}#plans">See hosting plans</a></p>
</section>
@endsection
