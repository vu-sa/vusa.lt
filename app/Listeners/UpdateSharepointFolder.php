<?php

namespace App\Listeners;

use App\Events\FileableNameUpdated;
use App\Exceptions\SharepointFolderRenameException;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Training;
use App\Services\Sharepoint\SharepointFileService;
use App\Services\Sharepoint\SharepointGraphService;
use App\Support\StagingProtection;
use Carbon\Carbon;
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

        $dirty = $fileable->getDirty();
        $original = $fileable->getOriginal();

        if ($fileable instanceof Meeting && $fileable->isDirty('start_time') && isset($original['start_time'])) {
            $oldName = Carbon::parse($original['start_time'])->format('Y-m-d H.i');
            $newName = Carbon::parse($dirty['start_time'])->format('Y-m-d H.i');
        } elseif (($fileable instanceof Duty || $fileable instanceof Institution) && $fileable->isDirty('name') && isset($original['name'])) {
            $oldName = $this->getTranslatableValue($original['name'], 'lt');
            $newName = $this->getTranslatableValue($dirty['name'], 'lt');
        } elseif ($fileable instanceof Training && $fileable->isDirty(['title', 'date'])) {
            $oldName = (clone $fileable)->setRawAttributes($fileable->getRawOriginal())->folderName();
            $newName = $fileable->folderName();
        } else {
            return;
        }

        if (! $oldName || ! $newName || $oldName === $newName) {
            return;
        }

        $tempFileable = (clone $fileable)->setRawAttributes($fileable->getRawOriginal())->unsetRelations();

        try {
            $oldPath = SharepointFileService::pathForFileableDriveItem($tempFileable);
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
        $fileable->getConnection()->afterCommit(function () use ($oldPath, $oldName, $newName, $fileableType, $fileableId): void {
            rescue(fn () => $this->rename($oldPath, $oldName, $newName, $fileableType, $fileableId));
        });
    }

    private function rename(string $oldPath, string $oldName, string $newName, string $fileableType, int|string $fileableId): void
    {
        $graph = app(SharepointGraphService::class, ['driveId' => config('filesystems.sharepoint.vusa_drive_id')]);
        $context = ['old_path' => $oldPath, 'fileable_type' => $fileableType, 'fileable_id' => $fileableId];

        if ($graph->getDriveItemObjectByPath($oldPath) === null) {
            Log::info('SharePoint folder does not exist, skipping rename', $context);

            return;
        }

        if ($graph->updateDriveItemByPath($oldPath, ['name' => $newName]) === null) {
            throw new SharepointFolderRenameException($oldPath, $oldName, $newName, $fileableType, $fileableId);
        }

        Log::info('SharePoint folder renamed successfully', [...$context, 'old_name' => $oldName, 'new_name' => $newName]);
    }

    private function getTranslatableValue(mixed $value, string $locale): ?string
    {
        if (is_array($value)) {
            return $value[$locale] ?? reset($value) ?: null;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded[$locale] ?? reset($decoded) ?: null;
            }

            return $value;
        }

        return null;
    }
}
