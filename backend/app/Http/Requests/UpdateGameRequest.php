<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGameRequest extends FormRequest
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
            'current_round_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('rounds', 'id')->where('status', 1),
            ],
            'current_question_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('questions', 'id')->where('status', 1),
            ],
        ];
    }
}
