<?php

namespace App\Services;

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\MonitorCheck;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class MonitorChecker
{
    /**
     * Cek satu monitor, simpan hasilnya, dan perbarui status + insiden.
     */
    public function check(Monitor $monitor): MonitorCheck
    {
        $result = $this->probe($monitor);

        return DB::transaction(function () use ($monitor, $result) {
            $check = $monitor->checks()->create($result + ['checked_at' => now()]);

            $this->applyResult($monitor, $check);

            return $check;
        });
    }

    /**
     * Lakukan HTTP request dan kembalikan hasil mentahnya.
     *
     * @return array{is_up: bool, status_code: int|null, response_time_ms: int|null, error: string|null}
     */
    private function probe(Monitor $monitor): array
    {
        if ($blocked = $this->blockedTargetReason($monitor->url)) {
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

    /**
     * Tolak target yang mengarah ke jaringan privat/lokal (pencegahan SSRF).
     */
    private function blockedTargetReason(string $url): ?string
    {
        if (config('pantau.allow_private_targets')) {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);

        if (! $host) {
            return 'URL tidak valid';
        }

        $host = trim($host, '[]');
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($ips === []) {
            return 'Domain tidak dapat di-resolve (DNS gagal)';
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return 'Alamat privat/lokal tidak diizinkan';
            }
        }

        return null;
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
