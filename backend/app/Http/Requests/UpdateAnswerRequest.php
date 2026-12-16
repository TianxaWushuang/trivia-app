<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use App\Models\Answer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateAnswerRequest extends FormRequest
{
    private ?Answer $answer = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $type = $this->input('type', $this->answer()->type->value);

        return [
            'type' => ['sometimes', new Enum(QuestionType::class)],
            'content' => [
                Rule::excludeIf($type !== QuestionType::TEXT->value),
                Rule::requiredIf($this->input('type') === QuestionType::TEXT->value),
                'string',
                'max:5000',
            ],
            'media' => [
                Rule::excludeIf($type === QuestionType::TEXT->value),
                Rule::requiredIf(
                    $this->input('type') !== null
                    && $type !== QuestionType::TEXT->value
                    && $type !== $this->answer()->type->value
                ),
                'file',
                ...$this->mediaRules($type),
            ],
            'is_correct' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function mediaRules(mixed $type): array
    {
        return match ($type) {
            QuestionType::IMAGE->value => ['mimes:jpeg,png,webp', 'max:5120'],
            QuestionType::AUDIO->value => ['mimetypes:audio/mpeg,audio/wav', 'max:10240'],
            QuestionType::VIDEO->value => ['mimetypes:video/mp4', 'max:102400'],
            default => [],
        };
    }

    private function answer(): Answer
    {
        return $this->answer ??= Answer::query()
            ->where('question_id', $this->route('question'))
            ->findOrFail($this->route('answer'));
    }
}
