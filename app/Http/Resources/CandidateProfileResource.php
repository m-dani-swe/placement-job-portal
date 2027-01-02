<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CandidateProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'headline' => $this->headline,
            'bio' => $this->bio,
            'city' => $this->city,
            'experience_years' => $this->experience_years,
            'visibility' => $this->visibility,
            'skills' => $this->user->skills->pluck('name'),
            'educations' => $this->educations->map->only(['institution', 'degree', 'start_year', 'end_year']),
            'experiences' => $this->experiences->map(fn ($item) => [
                'company_name' => $item->company_name,
                'title' => $item->title,
                'start_date' => $item->start_date->toDateString(),
                'end_date' => $item->end_date?->toDateString(),
                'description' => $item->description,
            ]),
        ];
    }
}
