<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'role' => $this->role,
            'repo_url' => $this->repo_url,
            'live_url' => $this->live_url,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'is_featured' => $this->is_featured,
            'evidence_file_id' => $this->evidence_file_id,
            'technologies' => $this->whenLoaded('technologies', fn () => $this->technologies->pluck('technology_name')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
