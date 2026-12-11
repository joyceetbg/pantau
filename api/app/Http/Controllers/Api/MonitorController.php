<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMonitorRequest;
use App\Http\Requests\UpdateMonitorRequest;
use App\Http\Resources\IncidentResource;
use App\Http\Resources\MonitorCheckResource;
use App\Http\Resources\MonitorResource;
use App\Models\Monitor;
use App\Services\MonitorChecker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MonitorController extends Controller
{
    /** Rentang waktu yang didukung untuk riwayat cek & uptime. */
    private const PERIODS = ['24h' => 1, '7d' => 7, '30d' => 30];

    /** Jumlah cek terakhir yang dikirim untuk heartbeat bar. */
    private const HEARTBEAT_SIZE = 40;

    public function index(Request $request): AnonymousResourceCollection
    {
        $since = now()->subDay();

        $monitors = $request->user()->monitors()
            ->with(['openIncident', 'recentChecks' => fn ($q) => $q->limit(self::HEARTBEAT_SIZE)])
            ->withCount([
                'checks as checks_24h' => fn (Builder $q) => $q->where('checked_at', '>=', $since),
                'checks as up_checks_24h' => fn (Builder $q) => $q->where('checked_at', '>=', $since)->where('is_up', true),
            ])
            ->withAvg(['checks' => fn (Builder $q) => $q->where('checked_at', '>=', $since)], 'response_time_ms')
            ->orderBy('name')
            ->get()
            ->each(function (Monitor $monitor) {
                $monitor->uptime = [
                    '24h' => $monitor->checks_24h > 0
                        ? round($monitor->up_checks_24h / $monitor->checks_24h * 100, 2)
                        : null,
                ];
            });

        return MonitorResource::collection($monitors);
    }

    public function store(StoreMonitorRequest $request): JsonResponse
    {
        $monitor = $request->user()->monitors()->create($request->validated());

        return (new MonitorResource($monitor->refresh()))->response()->setStatusCode(201);
    }

    public function show(Monitor $monitor): MonitorResource
    {
        Gate::authorize('view', $monitor);

        $monitor->load(['openIncident', 'recentChecks' => fn ($q) => $q->limit(self::HEARTBEAT_SIZE)])
            ->loadAvg(['checks' => fn (Builder $q) => $q->where('checked_at', '>=', now()->subDay())], 'response_time_ms');

        $monitor->uptime = collect(self::PERIODS)
            ->map(fn (int $days) => $monitor->uptimeSince(now()->subDays($days)))
            ->all();

        return new MonitorResource($monitor);
    }

    public function update(UpdateMonitorRequest $request, Monitor $monitor): MonitorResource
    {
        Gate::authorize('update', $monitor);

        $monitor->update($request->validated());

        return new MonitorResource($monitor);
    }

    public function destroy(Monitor $monitor): JsonResponse
    {
        Gate::authorize('delete', $monitor);

        $monitor->delete();

        return response()->json(null, 204);
    }

    /** Cek manual saat itu juga (tanpa menunggu jadwal). */
    public function check(Monitor $monitor, MonitorChecker $checker): MonitorCheckResource
    {
        Gate::authorize('update', $monitor);

        return new MonitorCheckResource($checker->check($monitor));
    }

    public function checks(Request $request, Monitor $monitor): AnonymousResourceCollection
    {
        Gate::authorize('view', $monitor);

        $period = $request->validate([
            'period' => ['sometimes', Rule::in(array_keys(self::PERIODS))],
        ])['period'] ?? '24h';

        $checks = $monitor->checks()
            ->where('checked_at', '>=', now()->subDays(self::PERIODS[$period]))
            ->orderBy('checked_at')
            ->get();

        return MonitorCheckResource::collection($checks);
    }

    public function incidents(Monitor $monitor): AnonymousResourceCollection
    {
        Gate::authorize('view', $monitor);

        return IncidentResource::collection(
            $monitor->incidents()->latest('started_at')->paginate(20)
        );
    }
}
