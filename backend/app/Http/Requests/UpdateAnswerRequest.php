<?php

namespace App\Http\Requests;

use App\Models\Answer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
        return [
            'content' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'media' => [
                'sometimes',
                'nullable',
                ...AnswerMediaRules::rules(),
            ],
            'remove_media' => ['sometimes', 'boolean'],
            'type' => ['prohibited'],
            'is_correct' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->boolean('remove_media') && $this->hasFile('media')) {
                $validator->errors()->add('media', __('messages.answer_media_conflict'));

                return;
            }

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $answer = $this->answer();
            $content = array_key_exists('content', $this->all())
                ? $this->input('content')
                : $answer->content;
            $willHaveMedia = $this->hasFile('media')
                || (! $this->boolean('remove_media') && $answer->media_path !== null);

            if (blank($content) && ! $willHaveMedia) {
                $validator->errors()->add('content', __('messages.answer_content_or_media_required'));
            }
        });
    }

    private function answer(): Answer
    {
        return $this->answer ??= Answer::query()
            ->where('question_id', $this->route('question'))
            ->findOrFail($this->route('answer'));
    }
}
