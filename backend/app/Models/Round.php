<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Round extends Model
{
    protected $fillable = [
        'title',
        'order',
        'status',
    ];

    public function quizz(): BelongsTo
    {
        return $this->belongsTo(Quizz::class, 'quizz_id');
    }
}
