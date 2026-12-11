<?php

namespace App\Http\Resources;

use App\Models\Incident;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Incident */
class IncidentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cause' => $this->cause,
            'started_at' => $this->started_at,
            'resolved_at' => $this->resolved_at,
            'is_ongoing' => $this->resolved_at === null,
            'duration_seconds' => $this->durationSeconds(),
        ];
    }
}
