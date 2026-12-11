<?php

namespace App\Console\Commands;

use App\Models\FileableFile;
use App\Services\Sharepoint\SharepointGraphService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * An admin's delete also sets deleted_externally_at when SharePoint refuses it, so only the window
 * in which sync errors hid files is rechecked; anything wider would bring those deletions back.
 */
#[Description('Recover attachments marked as externally deleted within a date window if they still exist in SharePoint')]
#[Signature('sharepoint:recheck-deleted-files
                            {--since= : First day (Y-m-d) of the window in which files were marked deleted}
                            {--until= : Last day (Y-m-d) of the window, today by default}
                            {--dry-run : List what would be restored without changing anything}')]
class RecheckDeletedSharepointFiles extends Command
{
    public function handle(): int
    {
        $driveId = config('filesystems.sharepoint.vusa_drive_id');
        if (blank($driveId)) {
            $this->error('filesystems.sharepoint.vusa_drive_id is not set; refusing to check against a default drive.');

            return self::FAILURE;
        }

        if (blank($this->option('since'))) {
            $this->error('Pass --since=Y-m-d: the first day files may have been hidden by sync errors.');

            return self::FAILURE;
        }

        $since = Carbon::parse((string) $this->option('since'))->startOfDay();
        $until = Carbon::parse((string) ($this->option('until') ?? today()->toDateString()))->endOfDay();
        $dryRun = (bool) $this->option('dry-run');

        $this->info("Checking drive {$driveId} for attachments marked deleted between {$since->toDateString()} and {$until->toDateString()}.");
        if ($dryRun) {
            $this->warn('DRY RUN - nothing will be restored');
        }

        $query = FileableFile::query()
            ->whereNotNull('deleted_externally_at')
            ->whereBetween('deleted_externally_at', [$since, $until]);
        $total = $query->count();
        $restored = 0;
        $failed = 0;

        if ($total > 0) {
            $graph = app(SharepointGraphService::class, ['driveId' => $driveId]);
            $bar = $this->output->createProgressBar($total);
            $bar->start();

            foreach ($query->lazyById(50) as $file) {
                try {
                    $item = $graph->getDriveItemById($file->sharepoint_id);
                    if ($item !== null && $item->getDeleted() === null) {
                        $restored += $dryRun ? 1 : FileableFile::query()->whereKey($file->getKey())
                            ->where('sharepoint_id', $file->sharepoint_id)
                            ->where('deleted_externally_at', $file->getRawOriginal('deleted_externally_at'))
                            ->update(['deleted_externally_at' => null]);
                        $this->line(" {$file->id} {$file->name} (marked {$file->deleted_externally_at}): found in SharePoint", verbosity: $dryRun ? 'normal' : 'v');
                    } else {
                        $this->line(" {$file->id}: missing in SharePoint", verbosity: 'v');
                    }
                } catch (Throwable $exception) {
                    $failed++;
                    $this->line(" {$file->id}: ".$exception->getMessage(), verbosity: 'v');
                }
                $bar->advance();
            }

            $bar->finish();
            $this->newLine();
        }

        $verb = $dryRun ? 'Would restore' : 'Restored';
        $this->info("Checked {$total} attachments. {$verb} {$restored}; {$failed} checks failed.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
