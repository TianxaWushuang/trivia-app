<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    protected $fillable = [
        'quizz_id',
        'host_id',
        'room_code',
        'current_round_id',
        'current_question_id',
        'status',
    ];

    public function quizz() : BelongsTo
    {
        return $this->belongsTo(Quizz::class, 'quizz_id');
    }

    public function user() : BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function currentRound(): BelongsTo
    {
        return $this->belongsTo(Round::class, 'current_round_id');
    }

    public function currentQuestion(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'current_question_id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(GamePlayer::class);
    }

    public function questionStates(): HasMany
    {
        return $this->hasMany(GameQuestionState::class);
    }
}
