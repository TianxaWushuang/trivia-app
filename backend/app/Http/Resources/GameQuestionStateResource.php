<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GameQuestionStateResource extends JsonResource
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
            'game_player_id' => $this->game_player_id,
            'question_id' => $this->question_id,
            'answer_given' => $this->answer_given,
            'is_correct' => (bool) $this->is_correct,
            'points_earned' => (int) $this->points_earned,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
