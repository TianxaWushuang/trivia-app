<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionResource extends JsonResource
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
            'content' => $this->content,
            'type' => $this->type,
            'points' => $this->points,
            'media_url' => $this->media_url,
            'status' => $this->status,
            'theme' => new ThemeResource($this->whenLoaded('theme')),
        ];
    }
}
