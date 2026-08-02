<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Game extends Model
{
    protected $fillable = [
        'room_code',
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

    public function round() : BelongsTo
    {
        return $this->belongsTo(Round::class, 'current_round_id');
    }

    public function question() : BelongsTo
    {
        return $this->belongsTo(Question::class, 'current_question_id');
    }
}
