<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnregistrerJeuRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nomJeu' => [
                'required',
                'string',
                'max:30',
                Rule::unique('jeux', 'nomJeu')->ignore($this->route('jeu'))
            ],
            'prix' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'description' => ['required', 'string', 'min:30', 'max:200'],
            'reduction' => ['required', 'numeric', 'min:0', 'max:75'],
            'date_limite_reduction' => [
                'nullable',
                Rule::requiredIf(fn() => (float)  $this->input('reduction') > 0),
                'date',
                'after_or_equal:today',
            ],
            'categorie' => ['required', 'string', 'in:Horreur,Action,Aventure,RPG'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }


    protected function prepareForValidation(): void
    {
        if ((float) $this->input('reduction') <= 0) {
            $this->merge(['date_limite_reduction' => null]);
        }
    }
}
