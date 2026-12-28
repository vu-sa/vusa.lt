<?php

namespace App\Listeners;

use App\Events\FileableNameUpdated;
use App\Jobs\RenameSharepointFolderJob;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Training;
use App\Services\Sharepoint\SharepointFileService;
use App\Support\StagingProtection;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UpdateSharepointFolder
{
    public function handle(FileableNameUpdated $event): void
    {
        if (StagingProtection::sharepointIsReadOnly(
            config('filesystems.sharepoint.site_id'),
            config('filesystems.sharepoint.vusa_drive_id'),
        )) {
            return;
        }

        if (app()->environment('testing')) {
            return;
        }

        $fileable = $event->fileable;

        if (! ($fileable instanceof Duty || $fileable instanceof Institution || $fileable instanceof Meeting || $fileable instanceof Training)) {
            return;
        }

        $original = (clone $fileable)->setRawAttributes($fileable->getRawOriginal())->unsetRelations();
        $oldName = SharepointFileService::folderNameForFileable($original);
        $newName = SharepointFileService::folderNameForFileable($fileable);

        if (! $oldName || ! $newName || $oldName === $newName) {
            return;
        }

        try {
            $oldPath = SharepointFileService::pathForFileableDriveItem($original);
        } catch (HttpException $e) {
            Log::warning('Could not determine old SharePoint path', [
                'error' => $e->getMessage(),
                'fileable_type' => $fileable->getMorphClass(),
                'fileable_id' => $fileable->id ?? null,
            ]);

            return;
        }

        $fileableType = $fileable::class;
        $fileableId = $fileable->getKey();
        $fileable->getConnection()->afterCommit(function () use ($oldPath, $oldName, $fileableType, $fileableId): void {
            RenameSharepointFolderJob::dispatch($fileableType, $fileableId, $oldPath, $oldName);
        });
    }
}
