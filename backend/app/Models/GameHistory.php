<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameHistory extends Model
{
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    protected $fillable = [
        'quizz_id',
        'game_id',
        'host_id',
        'winner_id',
        'started_at',
        'ended_at',
    ];

    public function quizz(): BelongsTo
    {
        return $this->belongsTo(Quizz::class, 'quizz_id');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'winner_id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(PlayerHistory::class, 'match_id');
    }
}
