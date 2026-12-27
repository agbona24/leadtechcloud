@extends('layout')
@section('header', 'over')
@section('full_title', config('app.name').': web hosting, domain names and servers')
@section('description', 'Register a domain, choose a hosting plan and get your website online. Free SSL, daily backups, 24/7 support and a 99.9% network uptime guarantee.')
@section('first_picture', asset('film/%s/d/000.webp').'?v=3,'.asset('film/%s/m/000.webp').'?v=3')
@section('content')
@include('home.hero')
<div class="over-film">
@include('home.trust')
@include('home.domains')
@include('home.plans')
</div>
@include('home.why')
<div class="over-film">
@include('home.reasons')
@include('home.solutions')
@include('home.migration')
@include('home.confidence')
@include('home.servers')
@include('home.questions')
</div>
@include('home.finale')
@endsection
