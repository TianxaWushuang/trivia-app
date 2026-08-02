<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameQuestionState extends Model
{
    protected $fillable = [
        'status',
    ];

    public function game() : BelongsTo
    {
        return $this->belongsTo(GameHistory::class, 'game_id');
    }

    public function question() : BelongsTo
    {
        return $this->belongsTo(Question::class, 'question_id');
    }
}
