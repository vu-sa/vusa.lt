<?php

namespace App\Console\Commands;

use App\Models\Calendar;
use App\Models\PublicInstitution;
use App\Models\PublicMeeting;
use App\Models\PublicNews;
use App\Models\PublicPage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

#[Description('Reconcile visibility in the public search index')]
#[Signature('search:sync-public {--full : Recheck all records, regardless of when they changed}')]
class SyncPublicSearchIndex extends Command
{
    private const int WINDOW_HOURS = 24;

    public function handle(): int
    {
        $full = (bool) $this->option('full');
        $news = PublicNews::withTrashed();
        $pages = PublicPage::withTrashed()->withSearchableRelations();
        $institutions = PublicInstitution::withTrashed();
        if (! config('scout.queue')) {
            $institutions->withSearchableRelations();
        }
        $calendar = Calendar::withTrashed()->withSearchableRelations();

        if (! $full) {
            $now = now()->toImmutable();
            $since = $now->subHours(self::WINDOW_HOURS);
            $until = $now->addHours(self::WINDOW_HOURS);
            $dates = [$since->toDateString(), $until->toDateString()];

            $news->where(fn (Builder $query) => $query
                ->where('updated_at', '>=', $since)
                ->orWhereBetween('publish_time', [$since, $until]));
            $pages->where('updated_at', '>=', $since);
            $institutions->where(fn (Builder $query) => $query
                ->where('updated_at', '>=', $since)
                ->orWhereHas('duties.dutiables', fn (Builder $query) => $query
                    ->whereBetween('start_date', $dates)
                    ->orWhereBetween('end_date', $dates)));
            $calendar->where(fn (Builder $query) => $query
                ->where('updated_at', '>=', $since)
                ->orWhereBetween('date', [$since, $until])
                ->orWhereBetween('end_date', [$since, $until]));
        }

        $synced = [
            'news' => $this->sync($news, 'news', fn (Collection $articles) => $articles->each->syncPublicSearchIndex()),
            'pages' => $this->sync($pages, 'pages'),
            'institutions' => $this->sync($institutions, 'institutions'),
            'calendar events' => $this->sync($calendar, 'calendar events'),
        ];

        if ($full) {
            $synced['meetings'] = $this->sync(PublicMeeting::withTrashed()->with('institutions.types'), 'meetings');
        }

        $summary = collect($synced)->map(fn (int $count, string $label) => "{$count} {$label}")->implode(', ');
        $this->info("Reconciled {$summary} with the public search index.");

        return self::SUCCESS;
    }

    /**
     * @template T of Calendar|PublicInstitution|PublicMeeting|PublicNews|PublicPage
     *
     * @param  Builder<T>  $query
     * @param  (callable(Collection<int, T>): mixed)|null  $reconcile
     */
    private function sync(Builder $query, string $label, ?callable $reconcile = null): int
    {
        $this->line("Checking {$label}");
        $bar = $this->output->createProgressBar($query->count());
        $bar->start();
        $synced = 0;

        $query->chunkById(100, function (Collection $models) use ($bar, $reconcile, &$synced): void {
            if ($reconcile === null) {
                [$in, $out] = $models->partition(fn ($model) => $model->shouldBeSearchable());
                $in->searchable();
                $out->unsearchable();
            } else {
                /** @var Collection<int, T> $models */
                $reconcile($models);
            }

            foreach ($models as $model) {
                $this->line(' '.$model->getKey(), verbosity: 'v');
            }
            $synced += $models->count();
            $bar->advance($models->count());
        });

        $bar->finish();
        $this->newLine();

        return $synced;
    }
}
