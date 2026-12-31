<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OpportunityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'type' => $this->type,
            'work_mode' => $this->work_mode,
            'city' => $this->city,
            'salary_min' => $this->salary_min,
            'salary_max' => $this->salary_max,
            'status' => $this->status,
            'moderation_status' => $this->moderation_status,
            'deadline' => $this->deadline?->toDateString(),
            'published_at' => $this->published_at,
            'company' => new CompanyResource($this->whenLoaded('company')),
            'skills' => $this->whenLoaded('skills', fn () => $this->skills->pluck('name')),
        ];
    }
}
