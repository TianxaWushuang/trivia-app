<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Player extends Model
{
    protected $fillable = [
        'name',
        'avatar_path',
        'code',
        'points',
        'status',
    ];

    protected $appends = [
        'average_score',
        'total_games',
        'total_wins',
        'current_streak',
        'longest_win_streak',
        'longest_loss_streak',
        'win_rate',
    ];

    protected static function booted(): void
    {
        static::creating(function (Player $player): void {
            if (blank($player->code)) {
                $player->code = self::generateUniqueCode();
            }
        });
    }

    public static function generateUniqueCode(): string
    {
        do {
            $code = Str::upper(Str::random(6));
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    public function matchRecords(): HasMany
    {
        return $this->hasMany(PlayerHistory::class, 'player_id');
    }

    private function calculateStreaks(): array
    {
        if ($this->relationLoaded('matchRecords')) {
            $history = $this->matchRecords
                ->sortBy(fn (PlayerHistory $record): array => [
                    $record->match?->ended_at?->timestamp ?? 0,
                    $record->id,
                ])
                ->pluck('is_winner')
                ->all();
        } else {
            $history = $this->matchRecords()
                ->join('game_histories', 'player_histories.match_id', '=', 'game_histories.id')
                ->orderBy('game_histories.ended_at')
                ->orderBy('player_histories.id')
                ->pluck('is_winner')
                ->all();
        }

        $longestWin = 0;
        $longestLoss = 0;
        $currentWin = 0;
        $currentLoss = 0;

        foreach ($history as $won) {
            if ($won) {
                $currentWin++;
                $currentLoss = 0;

                if ($currentWin > $longestWin) {
                    $longestWin = $currentWin;
                }
            } else {
                $currentLoss++;
                $currentWin = 0;

                if ($currentLoss > $longestLoss) {
                    $longestLoss = $currentLoss;
                }
            }
        }

        return [
            'current' => $currentWin > 0 ? $currentWin : -$currentLoss,
            'longestWin' => $longestWin,
            'longestLoss' => $longestLoss,
        ];
    }

    protected function averageScore(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->relationLoaded('matchRecords')
                ? ($this->matchRecords->avg('final_score') ?? 0)
                : ($this->matchRecords()->avg('final_score') ?? 0),
        );
    }

    protected function totalGames(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->relationLoaded('matchRecords')
                ? $this->matchRecords->count()
                : $this->matchRecords()->count(),
        );
    }

    protected function totalWins(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->relationLoaded('matchRecords')
                ? $this->matchRecords->where('is_winner', true)->count()
                : $this->matchRecords()->where('is_winner', true)->count(),
        );
    }

    protected function currentStreak(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->calculateStreaks()['current']
        );
    }

    protected function longestWinStreak(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->calculateStreaks()['longestWin']
        );
    }

    protected function longestLossStreak(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->calculateStreaks()['longestLoss']
        );
    }

    protected function winRate(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->total_games > 0 ? round(($this->total_wins / $this->total_games) * 100, 2) : 0,
        );
    }

    public function gamePlayers(): HasMany
    {
        return $this->hasMany(GamePlayer::class);
    }

    public function playerHistories(): HasMany
    {
        return $this->hasMany(PlayerHistory::class);
    }
}
