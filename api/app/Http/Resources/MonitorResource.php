<?php

namespace App\Http\Resources;

use App\Models\Monitor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Monitor */
class MonitorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => $this->url,
            'method' => $this->method,
            'expected_status' => $this->expected_status,
            'interval_minutes' => $this->interval_minutes,
            'timeout_seconds' => $this->timeout_seconds,
            'is_active' => $this->is_active,
            'is_public' => $this->is_public,
            'status' => $this->status,
            'last_checked_at' => $this->last_checked_at,
            'ssl_expires_at' => $this->ssl_expires_at,
            'ssl_checked_at' => $this->ssl_checked_at,
            'ssl_error' => $this->ssl_error,
            'uptime' => $this->when(isset($this->uptime), fn () => $this->uptime),
            'avg_response_time_ms' => $this->when(
                array_key_exists('checks_avg_response_time_ms', $this->getAttributes()),
                fn () => $this->checks_avg_response_time_ms === null ? null : (int) round($this->checks_avg_response_time_ms),
            ),
            'heartbeat' => $this->whenLoaded('recentChecks', fn () => $this->recentChecks
                ->reverse()
                ->values()
                ->map(fn ($c) => [
                    'is_up' => $c->is_up,
                    'response_time_ms' => $c->response_time_ms,
                    'checked_at' => $c->checked_at,
                ])),
            'open_incident' => new IncidentResource($this->whenLoaded('openIncident')),
            'created_at' => $this->created_at,
        ];
    }
}
