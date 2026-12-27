<?php

namespace App\Console\Commands;

use App\Actions\FetchMailingListArchive;
use App\Models\MailingList;
use App\Services\Mailman\HyperkittyClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Description('Copy new archived posts from HyperKitty for every mailing list')]
#[Signature('mailing-lists:fetch-archives')]
class FetchMailingListArchivesCommand extends Command
{
    public function handle(HyperkittyClient $hyperkitty, FetchMailingListArchive $fetch): int
    {
        if (! $hyperkitty->isConfigured()) {
            $this->warn('HyperKitty is not configured.');

            return self::SUCCESS;
        }

        $query = MailingList::query();
        $bar = $this->output->createProgressBar($query->count());
        $bar->start();
        $added = 0;
        $failed = 0;

        foreach ($query->lazyById() as $mailingList) {
            try {
                $imported = $fetch->execute($mailingList);
                $added += $imported;
                $pending = count($mailingList->archive_pending_messages ?? []);
                $this->line(" {$mailingList->address}: imported {$imported}, {$pending} pending", verbosity: 'v');
            } catch (Throwable $exception) {
                $failed++;
                Log::warning('Mailing list archive fetch failed', [
                    'list' => $mailingList->address,
                    'error' => $exception->getMessage(),
                ]);
                $this->warn("{$mailingList->address}: {$exception->getMessage()}");
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Imported {$added} messages. {$failed} lists had incomplete fetches.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
