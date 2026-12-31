<?php

namespace App\Jobs;

use App\Enums\SystemMaintenanceAction;
use Illuminate\Console\Command;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

class ReindexSearchJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1800;

    public int $uniqueFor = 3600;

    public bool $failOnTimeout = true;

    public function __construct()
    {
        // Scout registers its import commands in the CLI process.
        $this->onConnection(app()->isLocal() && config('queue.connections.long-running.driver') === 'sync'
            ? 'background'
            : 'long-running');
    }

    public function handle(): void
    {
        $command = (string) SystemMaintenanceAction::ReindexSearch->command();
        $exitCode = Artisan::call($command);

        if ($exitCode !== Command::SUCCESS) {
            throw new RuntimeException("{$command} exited with status {$exitCode}.");
        }
    }
}
