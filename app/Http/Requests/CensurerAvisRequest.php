<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CensurerAvisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'censor',
            $this->route('avis')
        ) ?? false;
    }

    public function rules(): array
    {
        return [
            'raison' => [
                'required',
                'string',
                'min:5',
                'max:500'
            ],
        ];
    }
}
