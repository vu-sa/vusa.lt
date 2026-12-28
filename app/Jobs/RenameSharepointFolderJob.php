<?php

namespace App\Jobs;

use App\Exceptions\SharepointFolderRenameException;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Training;
use App\Services\Sharepoint\SharepointFileService;
use App\Services\Sharepoint\SharepointGraphService;
use App\Support\StagingProtection;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class RenameSharepointFolderJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 30;

    public int $maxExceptions = 6;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 3600, 7200];

    public int $timeout = 60;

    /** @param  class-string<Duty|Institution|Meeting|Training>  $fileableType */
    public function __construct(
        public string $fileableType,
        public int|string $fileableId,
        public string $oldPath,
        public string $oldName,
    ) {}

    /** @return list<WithoutOverlapping> */
    public function middleware(): array
    {
        return [new WithoutOverlapping($this->fileableType.':'.$this->fileableId)
            ->releaseAfter(10)
            ->expireAfter(120)];
    }

    public function handle(): void
    {
        $driveId = config('filesystems.sharepoint.vusa_drive_id');

        if (StagingProtection::sharepointIsReadOnly(config('filesystems.sharepoint.site_id'), $driveId)) {
            return;
        }

        /** @var Duty|Institution|Meeting|Training|null $fileable */
        $fileable = $this->fileableType::query()->find($this->fileableId);
        $newName = $fileable === null ? null : SharepointFileService::folderNameForFileable($fileable);

        if (! $newName || $newName === $this->oldName) {
            return;
        }

        $graph = app(SharepointGraphService::class, ['driveId' => $driveId]);
        $folder = $graph->findDriveItemByPath($this->oldPath);

        if ($folder === null) {
            return;
        }

        $folderId = $folder->getId() ?? throw new SharepointFolderRenameException($this->oldPath, $this->oldName, $newName, $this->fileableType, $this->fileableId);
        $graph->renameDriveItem($folderId, $newName);
    }
}
