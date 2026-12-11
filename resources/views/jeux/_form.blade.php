<label for="image">{{ __('interface.image') }}</label>
<input id="image" name="image" type="file"
    accept="image/jpeg,image/png,image/webp">
@error('image') <p>{{ $message }}</p> @enderror

@csrf
<label for="nomJeu">{{ __('interface.game_name') }}</label>
<input id="nomJeu" name="nomJeu" value="{{ old('nomJeu', $jeu?->nomJeu) }}">
@error('nomJeu') <p>{{ $message }}</p> @enderror

<label for="prix">{{ __('interface.price') }}</label>
<input id="prix" name="prix" type="number" step="0.01" min="0" value="{{ old('prix', $jeu?->prix) }}">
@error('prix') <p>{{ $message }}</p> @enderror

<label for="description">{{ __('interface.description') }}</label>
<textarea id="description" name="description">{{ old('description', $jeu?->description) }}</textarea>
@error('description') <p>{{ $message }}</p> @enderror

<label for="categorie">{{ __('interface.category') }}</label>
<select id="categorie" name="categorie">
    @foreach (['Horreur', 'Action', 'Aventure', 'RPG'] as $categorie)
    <option value="{{ $categorie }}" @selected(old('categorie', $jeu?->categorie) === $categorie)>
        {{ __('interface.categories.' . $categorie) }}
    </option>
    @endforeach
</select>
@error('categorie') <p>{{ $message }}</p> @enderror

<label for="reduction">{{ __('interface.discount') }}</label>
<input
    id="reduction"
    name="reduction"
    type="number"
    min="0"
    max="75"
    step="1"
    value="{{ old('reduction', $jeu?->reductionActive() ? $jeu->reduction : 0) }}"
    @readonly($jeu?->reductionActive())>
@error('reduction') <p>{{ $message }}</p> @enderror

<label for="date_limite_reduction">{{ __('interface.discount_end_date') }}</label>
<input
    id="date_limite_reduction"
    name="date_limite_reduction"
    type="date"
    min="{{ today()->format('Y-m-d') }}"
    value="{{ old('date_limite_reduction', $jeu?->reductionActive() ? $jeu->date_limite_reduction->format('Y-m-d') : '') }}"
    @readonly($jeu?->reductionActive())>
@error('date_limite_reduction') <p>{{ $message }}</p> @enderror


<button type="submit">{{ __('interface.save') }}</button>