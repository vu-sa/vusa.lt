<?php

namespace App\Console\Commands;

use App\Models\Document;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

#[Description('Re-index published documents whose in-effect status flipped today (with catch-up)')]
#[Signature('documents:refresh-effect-status {--days=3 : Catch-up window in days for missed runs}')]
class RefreshDocumentEffectStatus extends Command
{
    public function handle(): int
    {
        $catchUpDays = max(0, (int) $this->option('days'));
        $today = Carbon::now('Europe/Vilnius')->startOfDay();

        $effectiveFrom = $today->copy()->subDays($catchUpDays)->toDateString();
        $effectiveTo = $today->toDateString();

        // A document stays in effect through its whole expiration_date and flips the day after.
        $expiredFrom = $today->copy()->subDays($catchUpDays + 1)->toDateString();
        $expiredTo = $today->copy()->subDay()->toDateString();

        $query = Document::query()
            ->published()
            ->where(function (Builder $query) use ($effectiveFrom, $effectiveTo, $expiredFrom, $expiredTo): void {
                $query->where(fn (Builder $q) => $q->whereDate('effective_date', '>=', $effectiveFrom)->whereDate('effective_date', '<=', $effectiveTo))
                    ->orWhere(fn (Builder $q) => $q->whereDate('expiration_date', '>=', $expiredFrom)->whereDate('expiration_date', '<=', $expiredTo));
            });

        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info('No documents flipped in-effect status.');

            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $reindexed = 0;

        $query->withSearchableRelations()
            ->chunkById(100, function ($documents) use ($bar, &$reindexed): void {
                $documents->searchable();
                $count = $documents->count();
                $reindexed += $count;
                $bar->advance($count);
            });

        $bar->finish();
        $this->newLine();

        Cache::tags(['documents'])->flush();

        $this->info("Re-indexed {$reindexed} document(s) whose in-effect status flipped.");

        return self::SUCCESS;
    }
}
