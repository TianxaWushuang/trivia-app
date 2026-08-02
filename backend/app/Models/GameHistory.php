<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameHistory extends Model
{
    protected $fillable = [
        'started_at',
        'ended_at',
    ];

    public function quizz() : BelongsTo
    {
        return $this->belongsTo(Quizz::class, 'quizz_id');
    }

    public function host() : BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function winner() : BelongsTo
    {
        return $this->belongsTo(Player::class, 'winner_id');
    }

    public function currentRound() : BelongsTo
    {
        return $this->belongsTo(Round::class, 'current_round_id');
    }

    public function currentQuestion() : BelongsTo
    {
        return $this->belongsTo(Question::class, 'current_question_id');
    }
}
