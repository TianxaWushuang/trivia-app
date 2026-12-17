<?php

namespace App\Http\Requests;

use App\Models\Round;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoundRequest extends FormRequest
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
        $round = Round::findOrFail($this->route('round'));

        return [
            'title' => 'sometimes|string|max:255',
            'order' => [
                'sometimes',
                'integer',
                'min:1',
                'max:127',
                Rule::unique('rounds', 'order')
                    ->where('quizz_id', $round->quizz_id)
                    ->ignore($round->id),
            ],
            'status' => 'sometimes|integer|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'title.string' => 'Le titre doit être une chaîne de caractères.',
            'title.max' => 'Le titre ne peut pas dépasser :max caractères.',
            'order.integer' => 'L\'ordre doit être un entier.',
            'order.min' => 'L\'ordre doit être au minimum 1.',
        ];
    }
}
