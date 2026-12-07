@extends('layouts.app')
@section('title', $jeu->nomJeu)

@section('content')

<div class="actions">
    @can('update',$jeu)
    <a class="btn btn-secondaire" href="{{ route('jeux.edit', $jeu) }}">Modifier</a>
    @endcan

    @can('delete',$jeu)
    <form method="post" action="{{ route('jeux.destroy', $jeu) }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn-danger">Supprimer</button>
    </form>
    @endcan

    @auth
    @if ($boutique)
    <a href="{{ route('account.show') }}">Jeu achete</a>
    @elseif ($panier)
    <a href="{{ route('panier.index') }}">Jeu dans le panier</a>
    @else
    <form method="POST" action="{{ route('panier.store',$jeu) }}">
        @csrf
        <button type="submit">Ajouter au panier</button>
    </form>
    @endif
    @endauth
</div>

@if ($jeu->image_path)
<img class="jeu-image" src="{{ Storage::disk('public')->url($jeu->image_path) }}"
    alt="{{ $jeu->nomJeu }}">
@endif

<article>
    <h1>{{ $jeu->nomJeu }}</h1>
    <p>{{ $jeu->description }}</p>
</article>

<h2>Commentaires</h2>
@forelse ($jeu->avis as $avis)
<article>
    <h3>{{ $avis->etoiles }} ★</h3>
    <p>{{ $avis->commentaire }}</p>
</article>
@empty
<p>Aucun avis.</p>
@endforelse
@endsection