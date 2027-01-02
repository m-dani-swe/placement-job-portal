<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'cover_note' => $this->cover_note,
            'applied_at' => $this->created_at,
            'opportunity' => new OpportunityResource($this->whenLoaded('opportunity')),
            // Only name and id, and only when the list was built for an employer or admin.
            'candidate' => $this->whenLoaded('candidate', fn () => $this->candidate->only(['id', 'name'])),
        ];
    }
}
