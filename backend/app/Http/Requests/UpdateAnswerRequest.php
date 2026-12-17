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
                'prohibited_if:remove_media,true',
                ...AnswerMediaRules::rules(),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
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
                $validator->errors()->add('content', 'An answer must contain text, media, or both.');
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
