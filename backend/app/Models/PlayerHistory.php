<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerHistory extends Model
{
    protected function casts(): array
    {
        return [
            'final_score' => 'integer',
            'is_winner' => 'boolean',
        ];
    }

    protected $fillable = [
        'player_id',
        'match_id',
        'final_score',
        'is_winner',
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
