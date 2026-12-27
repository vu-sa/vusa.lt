<?php

namespace App\Console\Commands;

use App\Models\Duty;
use App\Models\User;
use App\Support\MorphMap;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

#[Description('Re-index users and duties whose term status changed in the last three days')]
#[Signature('search:refresh-duty-terms')]
class RefreshDutyTermSearch extends Command
{
    public function handle(): int
    {
        $today = Carbon::today('Europe/Vilnius');
        $startFrom = $today->copy()->subDays(2)->toDateString();
        $startUntil = $today->toDateString();
        $endFrom = $today->copy()->subDays(3)->toDateString();
        $endUntil = $today->copy()->subDay()->toDateString();
        $changed = static function (Builder $terms) use ($startFrom, $startUntil, $endFrom, $endUntil): void {
            $terms->where(fn (Builder $query) => $query
                ->where(fn (Builder $start) => $start->whereDate('start_date', '>=', $startFrom)->whereDate('start_date', '<=', $startUntil))
                ->orWhere(fn (Builder $end) => $end->whereDate('end_date', '>=', $endFrom)->whereDate('end_date', '<=', $endUntil)));
        };

        $users = $this->reindex(User::query()->whereHas('dutiables', $changed), 'Users');
        $duties = $this->reindex(Duty::query()->whereHas('dutiables', function (Builder $terms) use ($changed): void {
            $terms->where('dutiable_type', MorphMap::alias(User::class));
            $changed($terms);
        }), 'Duties');

        $this->info("Re-indexed {$users} user(s) and {$duties} duty record(s).");

        return self::SUCCESS;
    }

    /** @param  Builder<User>|Builder<Duty>  $query */
    private function reindex(Builder $query, string $label): int
    {
        $this->line($label);
        $verbose = $this->output->isVerbose();
        $bar = $verbose ? null : $this->output->createProgressBar($query->count());
        $bar?->start();
        $reindexed = 0;

        $query->withSearchableRelations()->chunkById(100, function ($records) use ($bar, $verbose, &$reindexed): void {
            $records->searchableSync();
            $reindexed += $records->count();
            $bar?->advance($records->count());

            if ($verbose) {
                foreach ($records as $record) {
                    $this->line("Re-indexed {$record->getKey()}");
                }
            }
        });

        $bar?->finish();
        $this->newLine();

        return $reindexed;
    }
}
