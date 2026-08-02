<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamePlayer extends Model
{
    protected $fillable = [
        'score',
        'status',
    ];

    public function game() : BelongsTo
    {
        return $this->belongsTo(GameHistory::class, 'game_id');
    }

    public function player() : BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }
}
