<?php

namespace App\Services;

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\MonitorCheck;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MonitorChecker
{
    /** Sertifikat SSL cukup dicek ulang sekali sehari. */
    public const SSL_RECHECK_HOURS = 24;

    public function __construct(
        private TargetGuard $guard,
        private SslCertificateChecker $ssl,
    ) {}

    /**
     * Cek satu monitor, simpan hasilnya, dan perbarui status + insiden.
     */
    public function check(Monitor $monitor): MonitorCheck
    {
        $result = $this->probe($monitor);

        $check = DB::transaction(function () use ($monitor, $result) {
            $check = $monitor->checks()->create($result + ['checked_at' => now()]);

            $this->applyResult($monitor, $check);

            return $check;
        });

        if ($this->sslIsStale($monitor)) {
            $this->refreshSsl($monitor);
        }

        return $check;
    }

    /**
     * Perbarui tanggal kedaluwarsa sertifikat SSL (hanya untuk URL https).
     */
    public function refreshSsl(Monitor $monitor): void
    {
        if (! str_starts_with(strtolower($monitor->url), 'https://')) {
            return;
        }

        if ($blocked = $this->guard->blockedReason($monitor->url)) {
            $monitor->forceFill(['ssl_checked_at' => now(), 'ssl_error' => $blocked])->save();

            return;
        }

        try {
            $monitor->forceFill([
                'ssl_expires_at' => $this->ssl->expiresAt($monitor->url, $monitor->timeout_seconds),
                'ssl_error' => null,
            ]);
        } catch (RuntimeException $e) {
            $monitor->forceFill(['ssl_error' => $e->getMessage()]);
        }

        $monitor->forceFill(['ssl_checked_at' => now()])->save();
    }

    private function sslIsStale(Monitor $monitor): bool
    {
        return str_starts_with(strtolower($monitor->url), 'https://')
            && ($monitor->ssl_checked_at === null
                || $monitor->ssl_checked_at->lt(now()->subHours(self::SSL_RECHECK_HOURS)));
    }

    /**
     * Lakukan HTTP request dan kembalikan hasil mentahnya.
     *
     * @return array{is_up: bool, status_code: int|null, response_time_ms: int|null, error: string|null}
     */
    private function probe(Monitor $monitor): array
    {
        if ($blocked = $this->guard->blockedReason($monitor->url)) {
            return ['is_up' => false, 'status_code' => null, 'response_time_ms' => null, 'error' => $blocked];
        }

        $start = hrtime(true);

        try {
            $response = Http::timeout($monitor->timeout_seconds)
                ->connectTimeout(min(5, $monitor->timeout_seconds))
                ->withUserAgent('PantauMonitor/1.0')
                ->send($monitor->method->value, $monitor->url);

            $ms = (int) round((hrtime(true) - $start) / 1_000_000);
            $code = $response->status();
            $isUp = $code === $monitor->expected_status;

            return [
                'is_up' => $isUp,
                'status_code' => $code,
                'response_time_ms' => $ms,
                'error' => $isUp ? null : "Status code {$code}, diharapkan {$monitor->expected_status}",
            ];
        } catch (ConnectionException $e) {
            return [
                'is_up' => false,
                'status_code' => null,
                'response_time_ms' => null,
                'error' => $this->humanizeConnectionError($e->getMessage(), $monitor->timeout_seconds),
            ];
        } catch (Throwable $e) {
            return [
                'is_up' => false,
                'status_code' => null,
                'response_time_ms' => null,
                'error' => Str::limit($e->getMessage(), 250),
            ];
        }
    }

    /**
     * Perbarui status monitor dan buka/tutup insiden berdasarkan hasil cek.
     */
    private function applyResult(Monitor $monitor, MonitorCheck $check): void
    {
        $monitor->last_checked_at = $check->checked_at;
        $monitor->next_check_at = $check->checked_at->copy()->addMinutes($monitor->interval_minutes);

        $openIncident = $monitor->openIncident()->first();

        if ($check->is_up) {
            $monitor->consecutive_failures = 0;
            $monitor->status = MonitorStatus::Up;
            $openIncident?->update(['resolved_at' => $check->checked_at]);
        } else {
            $monitor->consecutive_failures++;

            if ($monitor->consecutive_failures >= Monitor::FAILURE_THRESHOLD) {
                $monitor->status = MonitorStatus::Down;

                if (! $openIncident) {
                    $monitor->incidents()->create([
                        'started_at' => $check->checked_at,
                        'cause' => $check->error ?? 'Tidak diketahui',
                    ]);
                }
            }
        }

        $monitor->save();
    }

    private function humanizeConnectionError(string $message, int $timeout): string
    {
        return match (true) {
            str_contains($message, 'resolve host') || str_contains($message, 'Resolving timed out') => 'Domain tidak dapat di-resolve (DNS gagal)',
            str_contains($message, 'timed out') => "Timeout setelah {$timeout} detik",
            str_contains($message, 'SSL') => 'Gagal verifikasi sertifikat SSL',
            str_contains($message, 'Connection refused') => 'Koneksi ditolak server',
            default => Str::limit($message, 250),
        };
    }
}
