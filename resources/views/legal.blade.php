@extends('layout')
@section('title', $title)
@section('content')
<article class="band legal"><h1>{{ $title }}</h1>{!! $html !!}</article>
@endsection
