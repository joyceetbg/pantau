<?php

namespace App\Http\Controllers\Api;

use App\Enums\MonitorStatus;
use App\Http\Controllers\Controller;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class StatusPageController extends Controller
{
    /**
     * Halaman status publik: hanya monitor yang ditandai is_public.
     * Sengaja tidak menampilkan URL agar alamat internal tidak bocor.
     */
    public function __invoke(User $user): JsonResponse
    {
        $since = now()->subDays(30);

        $monitors = $user->monitors()
            ->where('is_public', true)
            ->where('is_active', true)
            ->withCount([
                'checks as checks_30d' => fn (Builder $q) => $q->where('checked_at', '>=', $since),
                'checks as up_checks_30d' => fn (Builder $q) => $q->where('checked_at', '>=', $since)->where('is_up', true),
            ])
            ->with(['incidents' => fn ($q) => $q->where('started_at', '>=', $since)->latest('started_at')->limit(10)])
            ->orderBy('name')
            ->get();

        $allUp = $monitors->every(fn (Monitor $m) => $m->status !== MonitorStatus::Down);

        return response()->json([
            'owner' => $user->name,
            'overall' => $monitors->isEmpty() ? 'unknown' : ($allUp ? 'operational' : 'degraded'),
            'monitors' => $monitors->map(fn (Monitor $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'status' => $m->status,
                'uptime_30d' => $m->checks_30d > 0 ? round($m->up_checks_30d / $m->checks_30d * 100, 2) : null,
                'daily' => $m->dailyUptime(30),
                'recent_incidents' => $m->incidents->map(fn ($i) => [
                    'started_at' => $i->started_at,
                    'resolved_at' => $i->resolved_at,
                    'duration_seconds' => $i->durationSeconds(),
                ]),
            ]),
        ]);
    }
}
