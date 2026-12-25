@extends('layout')
@section('title', 'Temporarily unavailable')
@section('content')
<section class="band center"><h1>This page isn't available right now</h1><p>We couldn't reach our hosting system. Your basket is safe. Please try again in a few minutes.</p><p><a class="btn" href="{{ url()->current() }}">Try again</a></p></section>
@endsection
