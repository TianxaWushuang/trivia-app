<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoundResource extends JsonResource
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
            'quizz_id' => $this->quizz_id,
            'title' => $this->title,
            'order' => (int) $this->order,
            'status' => $this->status,
            'themes_count' => $this->whenCounted('themes'),
            // 'quizz' => new QuizzResource($this->whenLoaded('quizz')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
