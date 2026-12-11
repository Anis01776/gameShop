@extends('layouts.app')
@section('title', __('interface.published_games'))

@section('content')
<h1>{{ __('interface.published_games') }}</h1>

@can('create',App\Models\Jeu::class)
<a class="btn" href="{{route('jeux.create')}}">{{ __('interface.create_game')}}</a>
@endcan


<label for="search">{{ __('interface.search') }}</label>
<input id="search" type="search" autocomplete="off"
    data-search-url="{{ route('recherche.jeux') }}"
    data-searching="{{ __('interface.searching') }}"
    data-empty="{{ __('interface.no_results') }}"
    data-count="{{ __('interface.results') }}"
    data-error="{{ __('interface.search_error') }}">

<p id="search-status" role="status" aria-live="polite"></p>
<ul id="search-results"></ul>

<div class="jeux-grille">
    @forelse ($jeux as $jeu)
    <article class="jeu-carte">
        @if ($jeu->image_path)
        <img src="{{ Storage::disk(config('filesystems.uploads'))->url($jeu->image_path) }}"
            alt="{{ $jeu->image_path }}">
        @endif
        <h2><a href="{{ route('jeux.show', $jeu) }}">{{ $jeu->nomJeu }}</a></h2>
    </article>
    @empty
    <p>{{ __('interface.no_published') }}</p>
    @endforelse
</div>

{{ $jeux->links() }}
@endsection


@push('scripts')
<script src="{{ asset('js/recherche.js') }}" defer></script>
@endpush