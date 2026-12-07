@extends('layouts.app')
@section('title', __('interface.cart'))

@section('content')
<h1>{{ __('interface.my_cart') }}</h1>

@forelse ($items as $item)
    <div class="panier-ligne">
        @if ($item->jeu->image_path)
            <img
                class="panier-image"
                src="{{ Storage::disk('public')->url($item->jeu->image_path) }}"
                alt="{{ $item->jeu->nomJeu }}"
            >
        @endif

        <div class="panier-info">
            <h3>
                <a href="{{ route('jeux.show', $item->jeu) }}">
                    {{ $item->jeu->nomJeu }}
                </a>
            </h3>
        </div>

        <div class="panier-prix">
            @if ($item->jeu->reduction > 0)
                <del>
                    {{ number_format($item->jeu->prix, 2, ',', ' ') }} $
                </del>
                <strong>
                    {{ number_format($item->jeu->prix * (1 - $item->jeu->reduction / 100), 2, ',', ' ') }} $
                </strong>
            @else
                <strong>
                    {{ number_format($item->jeu->prix, 2, ',', ' ') }} $
                </strong>
            @endif
        </div>

        <form method="POST" action="{{ route('panier.destroy', $item) }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-danger">
                {{ __('interface.remove') }}
            </button>
        </form>
    </div>
@empty
    <p class="panier-vide">{{ __('interface.empty_cart') }}</p>
@endforelse

@if ($items->isNotEmpty())
    <p class="panier-total">
        <strong>
            {{ __('interface.total', [
                'amount' => number_format(
                    $items->sum(fn ($i) => $i->jeu->prix * (1 - $i->jeu->reduction / 100)),
                    2,
                    app()->getLocale() === 'fr' ? ',' : '.',
                    app()->getLocale() === 'fr' ? ' ' : ','
                ) . ' $',
            ]) }}
        </strong>
    </p>

    <form method="POST" action="{{ route('boutique.store') }}">
        @csrf
        <button type="submit">{{ __('interface.buy') }}</button>
    </form>
@endif
@endsection