<?php

namespace App\Console\Commands;

use App\Models\FileableFile;
use App\Services\Sharepoint\SharepointGraphService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Description('Recover attachments marked as externally deleted if they still exist in SharePoint')]
#[Signature('sharepoint:recheck-deleted-files')]
class RecheckDeletedSharepointFiles extends Command
{
    public function handle(): int
    {
        $query = FileableFile::query()->whereNotNull('deleted_externally_at');
        $total = $query->count();
        $restored = 0;
        $failed = 0;

        if ($total > 0) {
            $graph = app(SharepointGraphService::class, ['driveId' => config('filesystems.sharepoint.vusa_drive_id')]);
            $bar = $this->output->createProgressBar($total);
            $bar->start();

            foreach ($query->lazyById(50) as $file) {
                try {
                    if ($graph->getDriveItemById($file->sharepoint_id) !== null) {
                        $restored += FileableFile::query()->whereKey($file->getKey())
                            ->where('sharepoint_id', $file->sharepoint_id)
                            ->where('deleted_externally_at', $file->getRawOriginal('deleted_externally_at'))
                            ->update(['deleted_externally_at' => null]);
                        $this->line(" {$file->id}: found in SharePoint", verbosity: 'v');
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

        $this->info("Checked {$total} attachments. Restored {$restored}; {$failed} checks failed.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
