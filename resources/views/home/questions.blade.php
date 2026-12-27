@php
  $phone = '+1 855 211 0932 (US) or +44 20 3695 1294 (UK)';
  $questions = [
      'How does hosting work?' => 'Hosting is the space where your website lives. We keep your files on servers that are always connected, and your domain name leads visitors to them. You manage everything from a control panel in your browser.',
      'How do I register a domain?' => 'Search for the name you want, add it to your cart and choose how many years to keep it. We register it in your name once your payment is confirmed.',
      'What happens after payment?' => 'We email the login for your control panel to the address you gave. Your hosting account is ready to use from there, and any domains you ordered are registered once the payment is confirmed.',
      'Can I migrate my existing website?' => 'Yes. We move your files, databases and email for free, within a certain limit. Your old site stays online while we copy it.',
      'Can I upgrade my hosting plan?' => 'Yes. Start small, then upgrade from your control panel when your website grows.',
      'What happens when my hosting expires?' => 'We email you 14 and 7 days before your year ends. Plans paid by card or PayPal normally renew by themselves 7 days before the date. If a plan isn\'t renewed, the account is suspended. We keep your data for two months, then delete it for good.',
      'What payment methods are supported?' => 'You can pay with PayPal or by card, including Visa, Mastercard, American Express and Discover.'.($trial ? " The $trial-day hosting trial needs no payment." : ''),
      'How do I contact support?' => 'Customers can open a ticket in the control panel at any hour and get a reply within 1 hour. For questions before you buy, call '.$phone.' on weekdays.',
  ];
@endphp
<section class="band asked" id="questions">
  <h2 class="big">Questions, answered</h2>
  <x-questions :items="$questions" />
</section>
@push('head')
<x-structured :data="['@type' => 'FAQPage', 'mainEntity' => collect($questions)->map(fn ($a, $q) => ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]])->values()->all()]" />
@endpush
