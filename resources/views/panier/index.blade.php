@extends('layouts.app')
@section('title', __('interface.cart'))

@section('content')
<h1>{{ __('interface.my_cart') }}</h1>

@forelse ($items as $item)
<div class="panier-ligne">
    <span class="panier-nom">{{ $item->jeu->nomJeu }}</span>
    <span class="panier-prix">{{ number_format($item->jeu->prix, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} $</span>

    <form method="POST" action="{{ route('panier.destroy', $item) }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn-danger">{{ __('interface.remove') }}</button>
    </form>
</div>
@empty
<p class="panier-vide">{{ __('interface.empty_cart') }}</p>
@endforelse

@if ($items->isNotEmpty())
<p class="panier-total"><strong>{{ __('interface.total', [
    'amount' => number_format($items->sum(fn ($i) => $i->jeu->prix), 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') . ' $',
]) }}</strong></p>

<form method="POST" action="{{ route('boutique.store') }}">
    @csrf
    <button type="submit">{{ __('interface.buy') }}</button>
</form>
@endif
@endsection