<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateQuestionRequest extends FormRequest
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
            'content' => ['sometimes', 'string', 'max:255'],
            'points' => ['sometimes', 'integer', 'min:100'],
            'type' => ['sometimes', new Enum(QuestionType::class)],
            'media' => [
                'sometimes',
                'nullable',
                'file',
                ...$this->getMediaRules()
            ],
            'status' => ['sometimes', 'integer', 'in:0,1'],
        ];
    }

    private function getMediaRules(): array
    {
        return match ($this->input('type')) {
            QuestionType::IMAGE->value => ['mimes:jpeg,png,webp', 'max:5120'],
            QuestionType::AUDIO->value => ['mimetypes:audio/mpeg,audio/wav', 'max:10240'],
            QuestionType::VIDEO->value => ['mimetypes:video/mp4', 'max:102400'],
            default => [],
        };
    }

    public function messages(): array
    {
        return [
            'content.string' => 'Le contenu doit être une chaîne de caractères.',
            'content.max' => 'Le contenu ne peut pas dépasser :max caractères.',
            'points.integer' => 'Les points doivent être un entier.',
            'points.min' => 'Les points doivent être au minimum 100.',
            'status.integer' => 'Le statut doit être un entier.',
            'status' => 'Le statut n\'est pas valide.',
        ];
    }
}
