<?php

use App\Jobs\CheckMonitor;
use App\Models\Monitor;
use App\Models\MonitorCheck;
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

Schedule::command('monitors:dispatch')->everyMinute()->withoutOverlapping();

// Hapus riwayat cek lebih dari 30 hari agar database tidak membengkak.
Schedule::call(fn () => MonitorCheck::where('checked_at', '<', now()->subDays(31))->delete())
    ->daily()->name('prune-monitor-checks');
