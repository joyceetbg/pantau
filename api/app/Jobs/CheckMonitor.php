<?php

namespace App\Jobs;

use App\Models\Monitor;
use App\Services\MonitorChecker;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckMonitor implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Cegah satu monitor dicek dua kali bersamaan. */
    public int $uniqueFor = 120;

    public function __construct(public Monitor $monitor) {}

    public function uniqueId(): string
    {
        return (string) $this->monitor->id;
    }

    public function handle(MonitorChecker $checker): void
    {
        if ($this->monitor->is_active) {
            $checker->check($this->monitor);
        }
    }
}
