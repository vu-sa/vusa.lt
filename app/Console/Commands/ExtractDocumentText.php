<?php

namespace App\Console\Commands;

use App\Enums\DocumentContentStatus;
use App\Exceptions\PdfTextExtractorUnavailableException;
use App\Exceptions\SharepointThrottledException;
use App\Jobs\ExtractDocumentTextJob;
use App\Models\Document;
use App\Models\DocumentContent;
use App\Services\Documents\DocumentTextExtractionResult;
use App\Services\Documents\DocumentTextService;
use App\Services\Sharepoint\SharepointGraphService;
use Illuminate\Bus\Batch;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Sleep;
use Symfony\Component\Console\Helper\ProgressBar;

#[Description('Extract and index text from published SharePoint documents')]
#[Signature('documents:extract-text
    {--limit= : Process at most this many documents}
    {--force : Re-extract even when a final content row already exists}
    {--sync : Run in the foreground instead of queueing a batch}
    {--status : Show counts per status and how many searchable documents are still waiting}
    {--detach : Queue the batch and exit without waiting for progress}')]
class ExtractDocumentText extends Command
{
    /** About one document's work, so other jobs on the single long-running worker get their turn. */
    private const int DEFAULT_SPACING_MILLISECONDS = 5000;

    private const int DEFAULT_SYNC_DELAY_MILLISECONDS = 200;

    public function handle(DocumentTextService $service): int
    {
        if ($this->option('status')) {
            return $this->showStatus();
        }

        $force = (bool) $this->option('force');
        $limit = $this->option('limit') !== null ? max(0, (int) $this->option('limit')) : null;

        if ($this->option('sync')) {
            return $this->runSync($service, $force, $limit);
        }

        return $this->queueBatch($force, $limit);
    }

    private function showStatus(): int
    {
        $totalSearchable = Document::query()->published()->count();
        $waiting = $this->pendingQuery(force: false)->count();

        $counts = DocumentContent::query()
            ->whereHas('document', fn (Builder $query): Builder => $query->published())
            ->toBase()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $rows = array_map(
            static fn (DocumentContentStatus $status): array => [$status->value, (int) ($counts[$status->value] ?? 0)],
            DocumentContentStatus::cases(),
        );
        $rows[] = ['waiting', $waiting];
        $rows[] = ['total_searchable', $totalSearchable];

        $this->table(['Status', 'Count'], $rows);

        return self::SUCCESS;
    }

    private function runSync(DocumentTextService $service, bool $force, ?int $limit): int
    {
        $query = $this->pendingQuery($force);
        $available = (clone $query)->count();
        $total = $limit !== null ? min($available, $limit) : $available;

        if ($total === 0) {
            $this->info('No documents need text extraction.');

            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $counts = array_fill_keys([...DocumentContentStatus::values(), 'skipped'], 0);
        $processed = 0;
        $aborted = false;

        $documents = $limit !== null ? $query->limit($limit)->get() : $query->lazyById(100);

        foreach ($documents as $document) {
            try {
                $result = $this->extractInSync($service, $document, $force, $bar);
                $this->recordSyncResult($document, $result, $counts);
            } catch (PdfTextExtractorUnavailableException $e) {
                $bar->finish();
                $this->newLine();
                $this->error($e->getMessage());

                return self::FAILURE;
            } catch (SharepointThrottledException $e) {
                $bar->finish();
                $this->newLine();
                $this->warn("SharePoint asked to pause for {$e->retryAfterSeconds}s; rerun later to resume.");
                $aborted = true;

                break;
            } catch (\Throwable $e) {
                $service->recordFailure($document, $e);
                $counts[DocumentContentStatus::Failed->value]++;
                $this->line(" #{$document->id} failed: {$e->getMessage()}", verbosity: 'v');
            }

            $processed++;
            $bar->advance();

            if ($processed < $total) {
                Sleep::for(self::DEFAULT_SYNC_DELAY_MILLISECONDS)->milliseconds();
            }
        }

        if (! $aborted) {
            $bar->finish();
            $this->newLine();
        }

        $this->table(
            ['Status', 'Count'],
            array_map(static fn (string $key, int $value): array => [$key, $value], array_keys($counts), $counts),
        );

        return ($aborted || $counts[DocumentContentStatus::Failed->value] > 0) ? self::FAILURE : self::SUCCESS;
    }

    private function extractInSync(
        DocumentTextService $service,
        Document $document,
        bool $force,
        ProgressBar $bar,
    ): DocumentTextExtractionResult {
        try {
            return $service->extract($document, $force);
        } catch (SharepointThrottledException $e) {
            if ($e->retryAfterSeconds > SharepointGraphService::MAX_THROTTLE_WAIT_SECONDS) {
                throw $e;
            }

            $bar->clear();
            $this->warn("SharePoint throttled requests; waiting {$e->retryAfterSeconds}s before retrying.");
            $bar->display();
            Sleep::for($e->retryAfterSeconds)->seconds();

            return $service->extract($document, $force);
        }
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function recordSyncResult(Document $document, DocumentTextExtractionResult $result, array &$counts): void
    {
        if ($result->skipped) {
            $counts['skipped']++;
            $this->line(" #{$document->id} skipped (unchanged cTag)", verbosity: 'v');

            return;
        }

        if ($result->textChanged) {
            $fresh = $document->fresh();

            if ($fresh !== null && $fresh->shouldBeSearchable()) {
                $fresh->setRelation('content', $result->content);
                $fresh->searchable();
            }
        }

        $status = $result->content->status->value;
        $counts[$status]++;
        $this->line(" #{$document->id} {$status}", verbosity: 'v');
    }

    private function queueBatch(bool $force, ?int $limit): int
    {
        if ($limit === 0) {
            $this->info('No documents need text extraction.');

            return self::SUCCESS;
        }

        $query = $this->pendingQuery($force)->select(['id']);
        $documents = $limit !== null ? $query->limit($limit)->get() : $query->get();

        if ($documents->isEmpty()) {
            $this->info('No documents need text extraction.');

            return self::SUCCESS;
        }

        $jobs = [];
        $baseTime = now();

        foreach ($documents->values() as $index => $document) {
            $job = new ExtractDocumentTextJob($document, $force);

            if ($index > 0) {
                $job->delay($baseTime->copy()->addMilliseconds($index * self::DEFAULT_SPACING_MILLISECONDS));
            }

            $jobs[] = $job;
        }

        $batch = Bus::batch($jobs)
            ->name('documents:extract-text')
            ->onConnection('long-running')
            ->allowFailures()
            ->dispatch();

        $total = count($jobs);
        $this->info("Queued {$total} document(s) in batch {$batch->id} on long-running.");

        if (! $this->option('detach')) {
            return $this->followBatch($batch) ? self::SUCCESS : self::FAILURE;
        }

        return self::SUCCESS;
    }

    /** @return bool whether every document was processed */
    private function followBatch(Batch $batch): bool
    {
        $current = Bus::findBatch($batch->id);

        if ($current === null || $current->finished()) {
            return ! $current?->hasFailures();
        }

        $bar = $this->output->createProgressBar($current->totalJobs);
        $bar->start();

        while ($current !== null && ! $current->finished() && $current->pendingJobs - $current->failedJobs > 0) {
            $bar->setProgress($current->processedJobs());
            Sleep::for(1)->seconds();
            $current = Bus::findBatch($batch->id);
        }

        if ($current !== null) {
            $bar->setProgress($current->processedJobs());
        }

        $bar->finish();
        $this->newLine();

        if ($current !== null) {
            $this->info("Batch finished: {$current->processedJobs()}/{$current->totalJobs} processed, {$current->failedJobs} failed.");
        }

        return ! $current?->hasFailures();
    }

    /**
     * @return Builder<Document>
     */
    private function pendingQuery(bool $force): Builder
    {
        return Document::query()
            ->published()
            ->when(! $force, fn (Builder $query): Builder => $query->whereDoesntHave(
                'content',
                fn (Builder $content): Builder => $content->whereIn('status', DocumentContentStatus::finalValues()),
            ))
            ->orderBy('id');
    }
}
