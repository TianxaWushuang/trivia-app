<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Round extends Model
{
    protected $fillable = [
        'quizz_id',
        'title',
        'order',
        'status',
    ];

    public function quizz(): BelongsTo
    {
        return $this->belongsTo(Quizz::class, 'quizz_id');
    }

    public function themes(): HasMany
    {
        return $this->hasMany(Theme::class, 'round_id');
    }
}
