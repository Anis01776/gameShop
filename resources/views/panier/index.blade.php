@extends('layouts.app')
@section('title','Panier')

@section('content')
<h1>Mon panier</h1>

@forelse ($items as $item)
<div class="panier-ligne">
    <span class="panier-nom">{{ $item->jeu->nomJeu }}</span>
    <span class="panier-prix">{{ number_format($item->jeu->prix, 2) }} $</span>

    <form method="POST" action="{{ route('panier.destroy', $item) }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn-danger">Retirer</button>
    </form>
</div>
@empty
<p class="panier-vide">Le panier est vide</p>
@endforelse

@if ($items->isNotEmpty())
<p class="panier-total"><strong>Total : {{ number_format($items->sum(fn ($i) => $i->jeu->prix), 2) }} $</strong></p>
@endif


@if ($items->isNotEmpty())
<form method="POST" action="{{ route('boutique.store')}}">
    @csrf
    <button type="submit">Acheter</button>
</form>
@endif
@endsection