<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameQuestionState extends Model
{
    /**
     * A selected clue stays unavailable for the rest of its game.
     */
    public const STATUS_PLAYED = 1;

    protected $fillable = [
        'game_id',
        'question_id',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'game_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'question_id');
    }
}
