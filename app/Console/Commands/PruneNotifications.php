<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Description('Prune read notifications older than 90 days and all notifications older than 180 days')]
#[Signature('notifications:prune
    {--dry-run : Count eligible notifications without deleting them}')]
class PruneNotifications extends Command
{
    public function handle(): int
    {
        $now = now()->toImmutable();
        $expired = DB::table('notifications')
            ->where('created_at', '<', $now->subDays(90))
            ->where(fn (Builder $query) => $query->whereNotNull('read_at')->orWhere('created_at', '<', $now->subDays(180)));

        if ($this->option('dry-run')) {
            $this->info(sprintf('Would prune %d notification(s).', $expired->count()));

            return self::SUCCESS;
        }

        $deleted = 0;
        $bar = $this->output->createProgressBar();
        $bar->start();
        (clone $expired)->select('id')->chunkById(500, function (Collection $notifications) use ($expired, $bar, &$deleted): void {
            $deleted += (clone $expired)->whereIn('id', $notifications->pluck('id'))->delete();
            $bar->setProgress($deleted);
        });
        $bar->finish();
        $this->newLine();
        $this->info("Pruned {$deleted} notification(s).");

        return self::SUCCESS;
    }
}
