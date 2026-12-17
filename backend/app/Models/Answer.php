<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Answer extends Model
{
    protected $fillable = [
        'question_id',
        'content',
        'media_path',
        'original_name',
        'mime_type',
        'size',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    protected $appends = ['media_url'];

    protected function mediaUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->media_path
                ? route('api.v1.questions.answers.media', [
                    'question' => $this->question_id,
                    'answer' => $this->getKey(),
                ])
                : null,
        );
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
