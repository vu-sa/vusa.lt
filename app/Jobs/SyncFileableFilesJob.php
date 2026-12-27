<?php

namespace App\Jobs;

use App\Models\FileableFile;
use App\Services\Sharepoint\SharepointGraphService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Job to sync FileableFile records with SharePoint.
 *
 * This job checks if files still exist in SharePoint and marks
 * them as deleted_externally if they have been removed.
 *
 * Should be scheduled to run periodically (e.g., weekly).
 */
class SyncFileableFilesJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    private const int MAX_MARKED_DELETED = 5;

    private const float MAX_MARKED_DELETED_SHARE = 0.25;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $backoff = 60;

    /**
     * The maximum number of seconds the job can run before timing out.
     *
     * Sequential per-file SharePoint API calls over the full FileableFile backlog can run
     * well past the default 60s worker timeout; hence the long-running connection.
     */
    public int $timeout = 1800;

    public int $uniqueFor = 6600;

    /**
     * Create a new job instance.
     */
    public function __construct(
        /**
         * Optional: only sync files for a specific fileable type.
         */
        protected ?string $fileableType = null,
        /**
         * Optional: batch size for processing.
         */
        protected int $batchSize = 50
    ) {
        // retry_after there exceeds the timeout, so a run in progress is never handed to a second worker.
        $this->onConnection('long-running');
    }

    public function uniqueId(): string
    {
        return $this->fileableType ?? 'all';
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $sharepointService = app(SharepointGraphService::class, ['driveId' => config('filesystems.sharepoint.vusa_drive_id')]);

        $query = FileableFile::query()
            ->whereNull('deleted_externally_at');

        if ($this->fileableType) {
            $query->where('fileable_type', $this->fileableType);
        }

        $syncedCount = 0;
        $errorCount = 0;
        $checkedCount = 0;
        /** @var list<FileableFile> $missing */
        $missing = [];

        $query->chunkById($this->batchSize, function ($files) use ($sharepointService, &$syncedCount, &$errorCount, &$checkedCount, &$missing): void {
            foreach ($files as $file) {
                try {
                    $checkedCount++;
                    if ($this->syncFile($file, $sharepointService)) {
                        $syncedCount++;
                    } else {
                        $missing[] = $file;
                    }
                } catch (\Exception $e) {
                    $errorCount++;
                    Log::warning('Failed to sync FileableFile', [
                        'file_id' => $file->id,
                        'sharepoint_id' => $file->sharepoint_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });

        $deletedCount = $this->markMissing($missing, $checkedCount);

        Log::info('FileableFile sync completed', [
            'synced' => $syncedCount,
            'marked_deleted' => $deletedCount,
            'errors' => $errorCount,
            'fileable_type' => $this->fileableType ?? 'all',
        ]);

        if ($errorCount > $checkedCount / 2) {
            throw new \RuntimeException("SharePoint attachment sync failed for {$errorCount} of {$checkedCount} files.");
        }
    }

    /**
     * A wrong drive id answers 404 for every file, so a mass disappearance is refused rather than applied.
     *
     * @param  list<FileableFile>  $missing
     */
    protected function markMissing(array $missing, int $checkedCount): int
    {
        $limit = max(self::MAX_MARKED_DELETED, $checkedCount * self::MAX_MARKED_DELETED_SHARE);

        $everyFile = count($missing) > 1 && count($missing) === $checkedCount;

        if ($everyFile || count($missing) > $limit) {
            throw new \RuntimeException('SharePoint attachment sync refused to mark '.count($missing)." of {$checkedCount} files as deleted.");
        }

        foreach ($missing as $file) {
            $file->markAsDeletedExternally();
            Log::info('FileableFile marked as externally deleted', [
                'file_id' => $file->id,
                'name' => $file->name,
                'sharepoint_id' => $file->sharepoint_id,
            ]);
        }

        return count($missing);
    }

    /**
     * Refresh one file's metadata; false when SharePoint no longer has it.
     */
    protected function syncFile(FileableFile $file, SharepointGraphService $sharepointService): bool
    {
        $driveItem = $sharepointService->getDriveItemById($file->sharepoint_id);

        if ($driveItem === null || $driveItem->getDeleted() !== null) {
            return false;
        }

        // Update metadata from SharePoint
        $listItem = $driveItem->getListItem();
        /** @var array<string, mixed> $fields */
        $fields = $listItem?->getFields()?->getAdditionalData() ?? [];

        $file->update([
            'name' => $driveItem->getName() ?? $file->name,
            'size_bytes' => $driveItem->getSize() ?? $file->size_bytes,
            'mime_type' => $driveItem->getFile()?->getMimeType() ?? $file->mime_type,
            'file_type' => $fields['Type'] ?? $file->file_type,
            'description' => $fields['Description0'] ?? $file->description,
            'last_synced_at' => now(),
        ]);

        return true;
    }
}
