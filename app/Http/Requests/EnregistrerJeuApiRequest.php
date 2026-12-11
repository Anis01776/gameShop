<?php

namespace App\Http\Requests;

use App\Models\Jeu;
use Illuminate\Support\Facades\Gate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnregistrerJeuApiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if ($this->isMethod('post')) {
            return Gate::allows('create', Jeu::class);
        }

        return Gate::allows('update', $this->route('jeu'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $presence = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'nomJeu' => [
                $presence,
                'string',
                'max:30',
                Rule::unique('jeux', 'nomJeu')->ignore($this->route('jeu'))
            ],
            'prix' => [$presence, 'numeric', 'min:0', 'decimal:0,2'],
            'description' => [$presence, 'string', 'min:30', 'max:200'],
            'reduction' => [$presence, 'integer', 'min:0', 'max:75'],
            'date_limite_reduction' => [
                'nullable',
                Rule::requiredIf(function () {
                    if ($this->has('reduction')) {
                        return (float) $this->input('reduction') > 0;
                    }

                    // empêche d'effacer la date d'un jeu encore en réduction
                    return $this->has('date_limite_reduction')
                        && $this->route('jeu')?->reduction > 0;
                }),
                'date',
                'after_or_equal:today',
            ],
            'categorie' => [$presence, 'string', 'in:Horreur,Action,Aventure,RPG'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('reduction') && (float) $this->input('reduction') <= 0) {
            $this->merge(['date_limite_reduction' => null]);
        }
    }
}
