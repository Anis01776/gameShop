@extends('layouts.app')
@section('title', __('interface.account'))

@section('content')
@if (auth()->user()?->role === \App\Models\User::ROLE_MANAGER)
<a href="{{ route('admin.index') }}">{{ __('interface.administration') }}</a>
@endif
<h1>{{ __('interface.my_account', ['name' => $user->name]) }}</h1>

<details @if ($errors->hasAny(['name','password'])) open @endif >
    <summary>{{ __('interface.update_name')}}</summary>

    <form method="POST" action="{{ route('account.update') }}">
        @csrf
        @method('PATCH')
        <label for="name">{{ __('interface.name')}}</label>
        <input type="text" id="name" name="name" value="{{ old('name',auth()->user()->name) }}" required>
        @error('name') <p>{{ $message }}</p> @enderror

        <label for="password">{{ __('interface.password') }}</label>
        <input type="password" id="password" name="password" required>
        @error('password') <p>{{ $message }}</p> @enderror

        <button type="submit">{{ __('interface.save') }}</button>
    </form>
</details>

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

<h2>{{ __('interface.notifications') }}</h2>

@forelse ($user->notifications as $notification)

@if ($notification->type ===
\App\Notifications\AvisCensureNotification::class)

<article>
    <h3>{{ __('interface.review_censored') }}</h3>

    <p>
        {{ __('interface.game') }} :
        {{ $notification->data['nomJeu'] }}
    </p>

    <p>
        {{ __('interface.comment') }} :
        {{ $notification->data['commentaire'] }}
    </p>

    <p>
        {{ __('interface.censorship_reason') }} :
        {{ $notification->data['raison'] }}
    </p>

    <p>
        {{ __('interface.censure_by') }} :
        {{ $notification->data['user'] ?? '—' }}
    </p>

    <small>
        {{ $notification->created_at->format('Y-m-d H:i') }}
    </small>
</article>

@endif

@empty
<p>{{ __('interface.no_notifications') }}</p>
@endforelse

@endsection