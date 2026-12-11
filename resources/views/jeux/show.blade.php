@extends('layouts.app')
@section('title', $jeu->nomJeu)

@section('content')

<div class="actions">
    @can('update',$jeu)
    <a class="btn btn-secondaire" href="{{ route('jeux.edit', $jeu) }}">{{ __('interface.edit') }}</a>
    @endcan

    @can('delete',$jeu)
    <form method="post" action="{{ route('jeux.destroy', $jeu) }}"
        data-confirm="{{ __('interface.confirm_delete_game') }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn-danger">{{ __('interface.delete') }}</button>
    </form>
    @endcan

    @auth
    @if ($boutique)
    <a href="{{ route('account.show') }}">{{ __('interface.game_purchased') }}</a>
    @elseif ($panier)
    <a href="{{ route('panier.index') }}">{{ __('interface.game_in_cart') }}</a>
    @else
    <form method="POST" action="{{ route('panier.store',$jeu) }}">
        @csrf
        <button type="submit">{{ __('interface.add_to_cart') }}</button>
    </form>
    @endif
    @endauth
</div>

@if ($jeu->image_path)
<img class="jeu-image" src="{{ Storage::disk(config('filesystems.uploads'))->url($jeu->image_path) }}"
    alt="{{ $jeu->nomJeu }}">
@endif

<article>
    <h1>{{ $jeu->nomJeu }}</h1>
    <p>{{ $jeu->description }}</p>
</article>

<div class="prix">
    @if ($jeu->reductionActive())
    <p>
        {{ __('interface.original_price') }} :
        <del>{{ number_format($jeu->prix, 2) }} $</del>
    </p>

    <p>
        {{ __('interface.discounted_price') }} :
        {{ number_format($jeu->prixFinal(), 2) }} $
    </p>

    <p>
        {{ __('interface.discount') }} :
        <span>-{{ $jeu->reduction }} %</span>
    </p>

    <p>
        {{ __('interface.discount_end_date') }} :
        {{ $jeu->date_limite_reduction?->format('Y-m-d') }}
    </p>
    @else
    <p>
        {{ __('interface.price') }} :
        {{ number_format($jeu->prix, 2) }} $
    </p>
    @endif
</div>

<h2>{{ __('interface.comments') }}</h2>
@can('create', [App\Models\Avis::class,$jeu])
<details>
    <summary>{{ __('interface.add_comment') }}</summary>
    <form method="POST" action="{{ route('avis.store',$jeu) }}">
        @csrf
        <select name="etoiles" aria-label="{{ __('interface.rating') }}" required>
            @for ($i = 5; $i >= 0; $i--)
            <option value="{{$i}}">{{$i}} ★</option>
            @endfor
        </select>
        <textarea name="commentaire" aria-label="{{ __('interface.comment') }}" minlength="2" maxlength="255" required></textarea>
        <button type="submit">{{ __('interface.publish') }}</button>
    </form>
</details>
@endcan

@foreach ($errors->all() as $error)
<p>{{$error}}</p>
@endforeach

@forelse ($jeu->avis as $avis)
<article id="avis-{{ $avis->id }}">
    <h3>{{$avis->user->name}} : {{ $avis->etoiles }} ★</h3>
    <p>{{ $avis->commentaire }}</p>

    @can('update',$avis)
    <details>
        <summary>{{ __('interface.edit') }}</summary>
        <form method="POST" action="{{ route('avis.update',$avis) }}">
            @csrf
            @method('PUT')
            <select name="etoiles" aria-label="{{ __('interface.rating') }}" required>
                @for ($i = 5; $i >= 0; $i--)
                <option value="{{ $i }}" @selected($avis->etoiles == $i)>{{ $i }} ★</option>
                @endfor
            </select>
            <textarea name="commentaire" aria-label="{{ __('interface.comment') }}" minlength="2" maxlength="255" required>{{ $avis->commentaire }}</textarea>
            <button type="submit">{{ __('interface.save') }}</button>
        </form>
    </details>
    @endcan

    @can('delete',$avis)
    <form method="POST" action="{{ route('avis.destroy',$avis) }}">
        @csrf
        @method('DELETE')
        <button type="submit">{{ __('interface.delete') }}</button>
    </form>
    @endcan

    @can('censor', $avis)
    <details>
        <summary>{{ __('interface.censor') }}</summary>

        <form method="POST"
            action="{{ route('avis.censor', $avis) }}">

            @csrf
            @method('DELETE')

            <label for="raison-{{ $avis->id }}">
                {{ __('interface.censorship_reason') }}
            </label>

            <textarea
                id="raison-{{ $avis->id }}"
                name="raison"
                minlength="5"
                maxlength="500"
                required></textarea>

            <button type="submit" class="btn-danger">
                {{ __('interface.censor') }}
            </button>

        </form>
    </details>
    @endcan
</article>
@empty
<p>{{ __('interface.no_reviews') }}</p>
@endforelse
@endsection