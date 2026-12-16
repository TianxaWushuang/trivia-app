<?php

namespace App\Http\Resources;

use App\Models\GameQuestionState;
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
            'game_id' => $this->game_id,
            'question_id' => $this->question_id,
            'played' => (int) $this->status === GameQuestionState::STATUS_PLAYED,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
