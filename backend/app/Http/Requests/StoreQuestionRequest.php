<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreQuestionRequest extends FormRequest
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
            'content' => ['required', 'string', 'max:255'],
            'points'  => ['required', 'integer', 'min:100'],
            'type'    => ['required', new Enum(QuestionType::class)],
            'media'   => [
                'exclude_if:type,text',
                'required_unless:type,text',
                'file',
                ...$this->getMediaRules()
            ],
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
}
