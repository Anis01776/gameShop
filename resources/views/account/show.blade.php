@extends('layouts.app')
@section('title', __('interface.account'))

@section('content')
@if (auth()->user()?->role === \App\Models\User::ROLE_MANAGER)
<a href="{{ route('admin.index') }}">{{ __('interface.administration') }}</a>
@endif
<h1>{{ __('interface.my_account', ['name' => $user->name]) }}</h1>

<h2>{{ __('interface.my_games') }}</h2>
@forelse ($items as $item)
<p>{{ $item->jeu->nomJeu }}</p>
@empty
<p>{{ __('interface.no_purchased') }}</p>
@endforelse

<h2>{{ __('interface.my_reviews') }}</h2>
@forelse ($avis as $avi)
<p>{{ $avi->commentaire }}</p>
@empty
<p>{{ __('interface.no_reviews') }}</p>
@endforelse
@endsection