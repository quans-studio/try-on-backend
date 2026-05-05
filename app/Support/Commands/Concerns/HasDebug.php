<?php

namespace App\Support\Commands\Concerns;

use Illuminate\Console\Command;

/**
 * @mixin Command
 */
trait HasDebug
{
    protected float $time;

    public function startTime(): void
    {
        $this->time = microtime(true);
    }

    public function endTime(): void
    {
        $this->info('Time: ' . (microtime(true) - $this->time) . ' s');
    }

    public function dumpMemory(): void
    {
        $this->info('Memory: ' . (memory_get_usage(true) / 1024 / 1024) . ' MB');
        $this->info('Memory peak: ' . (memory_get_peak_usage(true) / 1024 / 1024) . ' MB');
    }
}
