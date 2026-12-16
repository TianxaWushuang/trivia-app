<?php

namespace App\Models;

use App\Enums\QuestionType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Question extends Model
{
    protected $fillable = [
        'theme_id',
        'content',
        'type',
        'points',
        'media_path',
        'original_name',
        'mime_type',
        'size',
        'status',
    ];

    protected $casts = [
        'type' => QuestionType::class,
    ];

    protected $appends = [
        'media_url',
    ];

    protected function mediaUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->media_path ? Storage::url($this->media_path) : null,
        );
    }

    public function theme() : BelongsTo
    {
        return $this->belongsTo(Theme::class, 'theme_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }
}
