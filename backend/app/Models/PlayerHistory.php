<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerHistory extends Model
{
    protected $fillable = [
        'final_score',
    ];

    public function player() : BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public function match() : BelongsTo
    {
        return $this->belongsTo(GameHistory::class, 'match_id');
    }
}
