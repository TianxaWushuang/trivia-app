<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRoundRequest extends FormRequest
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
            'quizz_id' => 'required|exists:quizzs,id,status,1',
            'title' => 'required|string|max:255',
            'order' => 'required|integer|min:1|max:127',
        ];
    }

    public function attributes(): array
    {
        return [
            'quizz_id' => 'quizz',
            'title' => 'titre',
            'order' => 'ordre',
        ];
    }

    public function messages(): array
    {
        return [
            'quizz_id.required' => 'Le champ ":attribute" est requis.',
            'quizz_id.exists' => 'Le ":attribute" sélectionné est invalide.',
            'title.required' => 'Le champ ":attribute" est requis.',
            'title.string' => 'Le champ ":attribute" doit être une chaîne de caractères.',
            'title.max' => 'Le champ ":attribute" ne peut pas dépasser :max caractères.',
            'order.required' => 'Le champ ":attribute" est requis.',
            'order.integer' => 'Le champ ":attribute" doit être un entier.',
            'order.min' => 'Le champ ":attribute" doit être au moins :min.',
        ];
    }
}
