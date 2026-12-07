@extends('layouts.app')

@section('title', __('interface.verify_email'))

@section('content')
<h1>{{ __('interface.verify_email') }}</h1>
<p>{{ __('interface.verification_sent') }}</p>

@if (session('status'))
<p>{{ session('status') }}</p>
@endif

<form method="post" action="{{ route('verification.send') }}">
    @csrf
    <button type="submit">{{ __('interface.resend_link') }}</button>
</form>
@endsection