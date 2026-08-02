<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlayerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar_path' => $this->avatar_path,
            'code' => $this->code,
            'points' => $this->points,
            'status' => $this->status,
            'average_score' => $this->average_score,
            'total_games' => $this->total_games,
            'total_wins' => $this->total_wins,
            'current_streak' => $this->current_streak,
            'longest_win_streak' => $this->longest_win_streak,
            'longest_loss_streak' => $this->longest_loss_streak,
            'win_rate' => $this->win_rate,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
