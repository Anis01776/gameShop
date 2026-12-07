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
@can('create', [App\Models\Avis::class,$jeu])
<details>
    <summary>Ajouter un commentaire</summary>
    <form method="POST" action="{{ route('avis.store',$jeu) }}">
        @csrf
        <select name="etoiles" required>
            @for ($i = 5; $i >= 0; $i--)
            <option value="{{$i}}">{{$i}}</option>
            @endfor
        </select>
        <textarea name="commentaire" minlength="2" maxlength="255" required></textarea>
        <button type="submit">Publier</button>
    </form>
</details>
@endcan

@foreach ($errors->all() as $error)
<p>{{$error}}</p>
@endforeach

@forelse ($jeu->avis as $avis)
<article>
    <h3>{{$avis->user->name}} : {{ $avis->etoiles }} ★</h3>
    <p>{{ $avis->commentaire }}</p>

    @can('update',$avis)
    <details>
        <summary>Modifier</summary>
        <form method="POST" action="{{ route('avis.update',$avis) }}">
            @csrf
            @method('PUT')
            <select name="etoiles" required>
                @for ($i = 5; $i >= 0; $i--)
                <option value="{{ $i }}" @selected($avis->etoiles == $i)>{{ $i }} ★</option>
                @endfor
            </select>
            <textarea name="commentaire" minlength="2" maxlength="255" required>{{ $avis->commentaire }}</textarea>
            <button type="submit">Enregistrer</button>
        </form>
    </details>
    @endcan

    @can('delete',$avis)
    <form method="POST" action="{{ route('avis.destroy',$avis) }}">
        @csrf
        @method('DELETE')
        <button type="submit">Supprimer</button>
    </form>
    @endcan
</article>
@empty
<p>Aucun avis.</p>
@endforelse
@endsection