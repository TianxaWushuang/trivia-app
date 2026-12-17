<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use App\Models\Question;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class UpdateQuestionRequest extends FormRequest
{
    private ?Question $question = null;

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
            'theme_id' => ['sometimes', Rule::exists('themes', 'id')->where('status', 1)],
            'content' => ['sometimes', 'string', 'max:255'],
            'points' => ['sometimes', 'integer', 'min:100', 'max:2147483647'],
            'type' => ['sometimes', new Enum(QuestionType::class)],
            'status' => ['sometimes', 'integer', 'in:0,1'],
            'media' => [
                Rule::excludeIf(
                    ($this->input('type') ?? $this->existingQuestionType()) === QuestionType::TEXT->value
                ),
                ...($this->mediaRequiredForTypeChange() ? ['required'] : ['sometimes']),
                'file',
                ...$this->getMediaRules(),
            ],
        ];
    }

    private function mediaRequiredForTypeChange(): bool
    {
        $question = $this->question();
        $requestedType = $this->input('type');

        if (
            $requestedType !== null
            && $requestedType !== QuestionType::TEXT->value
            && $question->type->value !== $requestedType
        ) {
            return true;
        }

        return false;
    }

    private function getMediaRules(): array
    {
        $type = $this->input('type', $this->existingQuestionType());

        return match ($type) {
            QuestionType::IMAGE->value => ['mimes:jpeg,png,webp', 'max:5120'],
            QuestionType::AUDIO->value => ['mimetypes:audio/mpeg,audio/wav', 'max:10240'],
            QuestionType::VIDEO->value => ['mimetypes:video/mp4', 'max:102400'],
            default => [],
        };
    }

    private function existingQuestionType(): string
    {
        return $this->question()->type->value;
    }

    private function question(): Question
    {
        return $this->question ??= Question::findOrFail($this->route('question'));
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $input = $this->all();

            if (
                $validator->errors()->isNotEmpty()
                || (! array_key_exists('theme_id', $input) && ! array_key_exists('points', $input))
            ) {
                return;
            }

            $question = $this->question();
            $themeId = $input['theme_id'] ?? $question->theme_id;
            $points = $input['points'] ?? $question->points;
            $duplicateExists = Question::query()
                ->where('theme_id', $themeId)
                ->where('points', $points)
                ->where('id', '!=', $question->id)
                ->exists();

            if ($duplicateExists) {
                $field = array_key_exists('points', $input) ? 'points' : 'theme_id';
                $validator->errors()->add($field, __('messages.duplicate_clue_value'));
            }
        });
    }

    public function messages(): array
    {
        return [
            'content.string' => 'Le contenu doit être une chaîne de caractères.',
            'content.max' => 'Le contenu ne peut pas dépasser :max caractères.',
            'points.integer' => 'Les points doivent être un entier.',
            'points.min' => 'Les points doivent être au minimum 100.',
        ];
    }
}
