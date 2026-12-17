<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'content' => ['nullable', 'required_without:media', 'string', 'max:5000'],
            'media' => ['nullable', 'required_without:content', ...AnswerMediaRules::rules()],
            'type' => ['prohibited'],
            'is_correct' => ['prohibited'],
        ];
    }
}
