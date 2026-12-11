<?php

namespace App\Models;

use App\Enums\HttpMethod;
use App\Enums\MonitorStatus;
use Database\Factories\MonitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

#[Fillable([
    'name', 'url', 'method', 'expected_status', 'interval_minutes',
    'timeout_seconds', 'is_active', 'is_public',
])]
class Monitor extends Model
{
    /** @use HasFactory<MonitorFactory> */
    use HasFactory;

    /** Jumlah kegagalan berturut-turut sebelum insiden dibuka. */
    public const FAILURE_THRESHOLD = 2;

    /**
     * Nilai default di sisi model, agar model yang baru dibuat langsung punya nilai
     * yang sama dengan default database tanpa perlu refresh().
     */
    protected $attributes = [
        'method' => 'GET',
        'expected_status' => 200,
        'interval_minutes' => 5,
        'timeout_seconds' => 10,
        'is_active' => true,
        'is_public' => false,
        'status' => 'pending',
        'consecutive_failures' => 0,
    ];

    protected function casts(): array
    {
        return [
            'method' => HttpMethod::class,
            'status' => MonitorStatus::class,
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'last_checked_at' => 'datetime',
            'next_check_at' => 'datetime',
            'ssl_expires_at' => 'datetime',
            'ssl_checked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<MonitorCheck, $this> */
    public function checks(): HasMany
    {
        return $this->hasMany(MonitorCheck::class);
    }

    /**
     * Cek terbaru (urut terbaru dulu), untuk heartbeat bar.
     *
     * @return HasMany<MonitorCheck, $this>
     */
    public function recentChecks(): HasMany
    {
        return $this->hasMany(MonitorCheck::class)->latest('checked_at');
    }

    /** @return HasMany<Incident, $this> */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    /** @return HasOne<Incident, $this> */
    public function openIncident(): HasOne
    {
        return $this->hasOne(Incident::class)->whereNull('resolved_at');
    }

    /**
     * Monitor aktif yang sudah waktunya dicek.
     *
     * @param  Builder<Monitor>  $query
     */
    public function scopeDue(Builder $query, ?Carbon $now = null): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q
                ->whereNull('next_check_at')
                ->orWhere('next_check_at', '<=', $now ?? now()));
    }

    /** Persentase uptime dalam rentang waktu tertentu (null jika belum ada data). */
    public function uptimeSince(Carbon $since): ?float
    {
        $stats = $this->checks()
            ->where('checked_at', '>=', $since)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN is_up THEN 1 ELSE 0 END) as up')
            ->first();

        if (! $stats || (int) $stats->total === 0) {
            return null;
        }

        return round(((int) $stats->up / (int) $stats->total) * 100, 2);
    }

    /**
     * Uptime per hari selama N hari terakhir (hari tanpa data bernilai null).
     *
     * @return list<array{date: string, uptime: float|null}>
     */
    public function dailyUptime(int $days = 30): array
    {
        $start = now()->subDays($days - 1)->startOfDay();

        // DATE() didukung SQLite maupun MySQL.
        $rows = $this->checks()
            ->where('checked_at', '>=', $start)
            ->selectRaw('DATE(checked_at) as day, COUNT(*) as total, SUM(CASE WHEN is_up THEN 1 ELSE 0 END) as up')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        return collect(range(0, $days - 1))->map(function (int $i) use ($start, $rows) {
            $date = $start->copy()->addDays($i)->toDateString();
            $row = $rows->get($date);

            return [
                'date' => $date,
                'uptime' => $row && $row->total > 0 ? round($row->up / $row->total * 100, 2) : null,
            ];
        })->all();
    }
}
