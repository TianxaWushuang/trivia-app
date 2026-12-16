<?php

namespace App\Models;

use App\Enums\QuestionType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Answer extends Model
{
    protected $fillable = [
        'question_id',
        'type',
        'content',
        'is_correct',
        'media_path',
        'original_name',
        'mime_type',
        'size',
    ];

    protected $casts = [
        'type' => QuestionType::class,
        'is_correct' => 'boolean',
    ];

    protected $appends = ['media_url'];

    protected function mediaUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->media_path ? Storage::disk('public')->url($this->media_path) : null,
        );
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
