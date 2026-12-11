<?php

use App\Jobs\CheckMonitor;
use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Services\MonitorChecker;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('monitors:dispatch', function () {
    $count = 0;

    Monitor::query()->due()->each(function (Monitor $monitor) use (&$count) {
        CheckMonitor::dispatch($monitor);
        $count++;
    });

    $this->info("{$count} monitor dikirim ke antrian.");
})->purpose('Kirim monitor yang sudah waktunya dicek ke antrian');

Artisan::command('monitors:check-ssl', function (MonitorChecker $checker) {
    $monitors = Monitor::query()->where('is_active', true)->where('url', 'like', 'https://%')->get();

    $monitors->each(fn (Monitor $monitor) => $checker->refreshSsl($monitor));

    $this->info("Sertifikat SSL {$monitors->count()} monitor diperbarui.");
})->purpose('Perbarui tanggal kedaluwarsa sertifikat SSL semua monitor https');

Schedule::command('monitors:dispatch')->everyMinute()->withoutOverlapping();
Schedule::command('monitors:check-ssl')->dailyAt('03:00')->withoutOverlapping();

// Hapus riwayat cek lebih dari 30 hari agar database tidak membengkak.
Schedule::call(fn () => MonitorCheck::where('checked_at', '<', now()->subDays(31))->delete())
    ->daily()->name('prune-monitor-checks');
