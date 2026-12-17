<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreThemeRequest extends FormRequest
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
            'round_id' => 'required|exists:rounds,id,status,1',
            'title' => [
                'required',
                'string',
                'max:255',
                Rule::unique('themes', 'title')->where('round_id', $this->input('round_id')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'round_id.required' => 'La manche est obligatoire.',
            'round_id.exists' => 'La manche sélectionnée est invalide.',
            'title.required' => 'Le titre est requis.',
            'title.string' => 'Le titre doit être une chaîne de caractères.',
            'title.max' => 'Le titre ne peut pas dépasser :max caractères.',
        ];
    }
}
