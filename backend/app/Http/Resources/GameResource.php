<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GameResource extends JsonResource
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
            'room_code' => $this->room_code,
            'quizz_id' => $this->quizz_id,
            'host_id' => $this->host_id,
            'current_round_id' => $this->current_round_id,
            'current_question_id' => $this->current_question_id,
            'current_round' => new RoundResource($this->whenLoaded('currentRound')),
            'current_question' => new QuestionResource($this->whenLoaded('currentQuestion')),
            'question_states' => GameQuestionStateResource::collection($this->whenLoaded('questionStates')),
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
