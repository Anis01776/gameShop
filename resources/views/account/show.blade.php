@extends('layouts.app')
@section('title', __('interface.account'))

@section('content')
@if (auth()->user()?->role === \App\Models\User::ROLE_MANAGER)
<a href="{{ route('admin.index') }}">{{ __('interface.administration') }}</a>
@endif
<h1>{{ __('interface.my_account', ['name' => $user->name]) }}</h1>

<h2>{{ __('interface.my_games') }}</h2>
@forelse ($items as $item)
<div>
    <a class="panier-nom" href="{{ route('jeux.show', $item->jeu) }}">
        {{ $item->jeu->nomJeu }}
    </a>
</div>
@empty
<p>{{ __('interface.no_purchased') }}</p>
@endforelse

<h2>{{ __('interface.my_reviews') }}</h2>

@forelse ($avis as $avi)
<div class="avis-compte">
    <h3>{{ $avi->jeu->nomJeu }}</h3>

    <p>{{ $avi->commentaire }}</p>

    <a href="{{ route('avis.show', $avi) }}">
        {{ __('interface.view_review') }}
    </a>
</div>
@empty
<p>{{ __('interface.no_reviews') }}</p>
@endforelse
@endsection