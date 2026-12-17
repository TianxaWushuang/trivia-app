<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameQuestionAttempt extends Model
{
    public const OUTCOME_PENDING = 'pending';

    public const OUTCOME_CORRECT = 'correct';

    public const OUTCOME_INCORRECT = 'incorrect';

    public const OUTCOME_CANCELLED = 'cancelled';

    protected $fillable = [
        'game_id',
        'question_id',
        'player_id',
        'outcome',
        'points_awarded',
    ];

    protected $casts = [
        'points_awarded' => 'integer',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
