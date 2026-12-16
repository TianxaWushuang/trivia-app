<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'title' => 'required|string|max:255',
            'order' => 'required|integer|min:1|max:127',
        ];
    }

    public function messages(): array
    {
        return [
            'round_id.required' => 'Le round est requis.',
            'round_id.exists' => 'Le round sélectionné est invalide.',
            'title.required' => 'Le titre est requis.',
            'title.string' => 'Le titre doit être une chaîne de caractères.',
            'title.max' => 'Le titre ne peut pas dépasser :max caractères.',
            'order.required' => 'L\'ordre est requis.',
            'order.integer' => 'L\'ordre doit être un entier.',
            'order.min' => 'L\'ordre doit être au minimum 1.',
        ];
    }
}
