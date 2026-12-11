<?php

namespace Database\Seeders;

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Akun demo: demo@pantau.test / password
     * Berisi beberapa monitor dengan riwayat cek 30 hari terakhir.
     * URL-nya sungguhan agar pengecekan di production memberi hasil nyata;
     * "Panel Admin" sengaja menunjuk endpoint yang selalu membalas 503 untuk contoh insiden.
     */
    public function run(): void
    {
        // Aman dijalankan berulang (mis. di setiap deploy): lewati jika akun demo sudah ada.
        if (User::where('email', config('pantau.demo_email'))->exists()) {
            $this->command?->info('Akun demo sudah ada, seeding dilewati.');

            return;
        }

        // Tanpa factory: Faker hanya ada di dependensi dev, sedangkan seeder ini juga dijalankan di production.
        $user = User::create([
            'name' => 'Rina Kartika',
            'username' => 'demo',
            'email' => config('pantau.demo_email'),
            'password' => 'password',
        ]);

        $this->seedMonitor($user, 'Website Utama', 'https://example.com', baseMs: 220, outages: [[30, 18], [400, 95]], public: true);
        $this->seedMonitor($user, 'API Produk', 'https://api.github.com', baseMs: 140, outages: [[600, 40], [100, 6], [20, 9]], public: true);
        $this->seedMonitor($user, 'Blog', 'https://www.wikipedia.org', baseMs: 480, public: true);
        $this->seedMonitor($user, 'Panel Admin', 'https://httpbin.org/status/503', baseMs: 310, downNow: true);
        $this->seedMonitor($user, 'Server Staging', 'https://staging.example.com', baseMs: 650, active: false);
    }

    /**
     * @param  array<int, array{0: int, 1: int}>  $outages  [jam yang lalu, durasi menit]
     */
    private function seedMonitor(
        User $user,
        string $name,
        string $url,
        int $baseMs,
        array $outages = [],
        bool $public = false,
        bool $downNow = false,
        bool $active = true,
    ): void {
        $monitor = $user->monitors()->create([
            'name' => $name,
            'url' => $url,
            'interval_minutes' => 15,
            'is_public' => $public,
            'is_active' => $active,
        ]);

        // Monitor yang dijeda berhenti dicek 3 hari lalu.
        $now = $active ? now()->startOfMinute() : now()->startOfMinute()->subDays(3);
        $start = now()->startOfMinute()->subDays(30);
        $rows = [];

        for ($t = $start->copy(); $t->lte($now); $t->addMinutes(15)) {
            $hoursAgo = $t->diffInMinutes($now) / 60;
            $isDown = ($downNow && $hoursAgo < 0.75) || collect($outages)->contains(
                fn ($o) => $hoursAgo <= $o[0] && $hoursAgo >= $o[0] - $o[1] / 60 - 0.25
            );

            // Pola harian: lebih lambat di jam sibuk.
            $wave = (int) (sin($t->hour / 24 * 2 * M_PI) * $baseMs * 0.25);

            $rows[] = [
                'monitor_id' => $monitor->id,
                'is_up' => ! $isDown,
                'status_code' => $isDown ? 503 : 200,
                'response_time_ms' => $isDown ? null : max(40, $baseMs + $wave + random_int(-40, 90)),
                'error' => $isDown ? 'Status code 503, diharapkan 200' : null,
                'checked_at' => $t->copy(),
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            $monitor->checks()->insert($chunk);
        }

        foreach ($outages as [$hoursAgo, $minutes]) {
            $begin = $now->copy()->subMinutes($hoursAgo * 60);
            $monitor->incidents()->create([
                'started_at' => $begin,
                'resolved_at' => $begin->copy()->addMinutes($minutes),
                'cause' => 'Status code 503, diharapkan 200',
            ]);
        }

        if ($downNow) {
            $monitor->incidents()->create([
                'started_at' => $now->copy()->subMinutes(45),
                'cause' => 'Timeout setelah 10 detik',
            ]);
        }

        $monitor->forceFill([
            'status' => $downNow ? MonitorStatus::Down : MonitorStatus::Up,
            'consecutive_failures' => $downNow ? 3 : 0,
            'last_checked_at' => $now,
            'next_check_at' => $active ? $now->copy()->addMinutes(15) : null,
            'ssl_expires_at' => Carbon::now()->addDays($downNow ? 9 : 74),
            'ssl_checked_at' => $now,
        ])->save();
    }
}
