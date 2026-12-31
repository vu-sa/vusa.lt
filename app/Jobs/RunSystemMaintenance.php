<?php

namespace App\Jobs;

use App\Enums\SystemMaintenanceAction;
use App\Models\Document;
use App\Services\Monitoring\MaintenanceRunLog;
use Illuminate\Bus\Batch;
use Illuminate\Console\Command;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use RuntimeException;
use Throwable;

class RunSystemMaintenance implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout;

    public bool $failOnTimeout = true;

    public function __construct(public string $runId, public SystemMaintenanceAction $action)
    {
        $documents = $action === SystemMaintenanceAction::SyncSharepointDocuments;
        $this->timeout = $documents ? 60 : 1800;
        if (! $documents) {
            $this->onConnection('long-running');
        }
    }

    public function handle(MaintenanceRunLog $runs): void
    {
        if (! $runs->start($this->runId)) {
            return;
        }

        if ($this->action === SystemMaintenanceAction::SyncSharepointDocuments) {
            $this->checkDocuments($runs);

            return;
        }

        $command = $this->action->command();
        if ($command === null || Artisan::call($command, ['--maintenance-run' => $this->runId]) !== Command::SUCCESS) {
            throw new RuntimeException("Maintenance command {$command} failed for run {$this->runId}.");
        }

        $runs->finish($this->runId, 'completed');
    }

    private function checkDocuments(MaintenanceRunLog $runs): void
    {
        $runId = $this->runId;
        $refresh = new SyncStaleDocumentsJob;
        $documents = $refresh->documentsToRefresh()->values();
        $runs->progress($runId, 'documents', 0, $documents->count());

        if ($documents->isEmpty()) {
            $runs->finish($runId, 'completed');

            return;
        }

        $jobs = $documents->map(fn (Document $document, int $index) => (new SyncDocumentFromSharePointJob($document, maintenanceCheck: true))
            ->delay(now()->addMilliseconds($index * $refresh->spacingMilliseconds)));

        $batch = Bus::batch($jobs)->name('SharePoint maintenance '.$runId)
            ->allowFailures()
            ->before(static fn (Batch $batch) => app(MaintenanceRunLog::class)->attachBatch($runId, $batch))
            ->finally(static fn (Batch $batch) => app(MaintenanceRunLog::class)->finishBatch($runId, $batch))
            ->dispatch();

        $runs->attachBatch($runId, $batch);
    }

    public function failed(?Throwable $exception): void
    {
        app(MaintenanceRunLog::class)->finish($this->runId, 'failed');
    }
}
