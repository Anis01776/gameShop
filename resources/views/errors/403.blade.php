@extends('layouts.app')
@section('title', __('interface.access_denied'))

@section('content')
<h1>{{ __('interface.access_denied') }}</h1>
<p>{{ __('interface.no_permission') }}</p>
<a href="{{ route('home') }}">{{ __('interface.back_home') }}</a>
@endsection