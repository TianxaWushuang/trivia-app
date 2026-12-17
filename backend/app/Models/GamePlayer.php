<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamePlayer extends Model
{
    protected $hidden = [
        'access_token_hash',
    ];

    protected $fillable = [
        'game_id',
        'player_id',
        'score',
        'status',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'game_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public static function hashAccessToken(?string $accessToken): ?string
    {
        if ($accessToken === null || preg_match('/^[A-Za-z0-9]{64}$/D', $accessToken) !== 1) {
            return null;
        }

        return hash('sha256', $accessToken);
    }
}
