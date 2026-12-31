<?php

namespace App\Console\Commands;

use App\Models\Calendar;
use App\Models\PublicInstitution;
use App\Models\PublicMeeting;
use App\Models\PublicNews;
use App\Models\PublicPage;
use App\Services\Monitoring\MaintenanceRunLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Psr\Http\Client\NetworkExceptionInterface;
use Symfony\Component\Console\Helper\ProgressBar;
use Throwable;
use Typesense\Exceptions\HTTPStatus0Error;
use Typesense\Exceptions\TypesenseClientError;

#[Description('Reconcile visibility in the public search index')]
#[Signature('search:sync-public {--full : Recheck all records, regardless of when they changed} {--maintenance-run= : Dashboard run ID}')]
class SyncPublicSearchIndex extends Command
{
    private const int WINDOW_HOURS = 24;

    /** @var array<string, true> */
    private array $reported = [];

    public function handle(): int
    {
        $this->reported = [];
        $full = (bool) $this->option('full');
        $news = PublicNews::withTrashed();
        $pages = PublicPage::withTrashed()->withSearchableRelations();
        $institutions = PublicInstitution::withTrashed()->withSearchableRelations();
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

        $stages = [
            'news' => fn () => $this->sync($news, 'news', fn (PublicNews $article) => $article->syncPublicSearchIndex()),
            'pages' => fn () => $this->sync($pages, 'pages'),
            'institutions' => fn () => $this->sync($institutions, 'institutions'),
            'calendar' => fn () => $this->sync($calendar, 'calendar events'),
        ];

        if ($full) {
            $stages['meetings'] = fn () => $this->sync(PublicMeeting::withTrashed()->with('institutions.types'), 'meetings');
        }

        $run = $this->option('maintenance-run');
        $synced = [];
        foreach ($stages as $stage => $sync) {
            if (is_string($run)) {
                app(MaintenanceRunLog::class)->progress($run, $stage, count($synced), count($stages));
            }
            $synced[$stage === 'calendar' ? 'calendar events' : $stage] = $sync();
        }

        if (is_string($run)) {
            app(MaintenanceRunLog::class)->progress($run, 'public_search', count($synced), count($stages));
        }

        $summary = collect($synced)->map(fn (int $count, string $label) => "{$count} {$label}")->implode(', ');
        $this->info("Reconciled {$summary} with the public search index.");

        return $this->reported === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @template T of Calendar|PublicInstitution|PublicMeeting|PublicNews|PublicPage
     *
     * @param  Builder<T>  $query
     * @param  (callable(T): void)|null  $reconcile
     */
    private function sync(Builder $query, string $label, ?callable $reconcile = null): int
    {
        $this->line("Checking {$label}");
        $synced = 0;
        $bar = null;

        try {
            $bar = $this->output->createProgressBar($query->count());
            $bar->start();

            $query->chunkById(100, function (Collection $models) use ($bar, $reconcile, &$synced): bool {
                return $this->syncChunk($models, $bar, $synced, $reconcile);
            });
        } catch (Throwable $exception) {
            $this->reportFailure($exception);
        }

        $bar?->finish();
        $this->newLine();

        return $synced;
    }

    /**
     * @template T of Calendar|PublicInstitution|PublicMeeting|PublicNews|PublicPage
     *
     * @param  Collection<int, T>  $models
     * @param  (callable(T): void)|null  $reconcile
     */
    private function syncChunk(Collection $models, ProgressBar $bar, int &$synced, ?callable $reconcile): bool
    {
        foreach ($models as $model) {
            $this->line(' '.$model->getKey(), verbosity: 'v');
        }

        // News takes a fresh row lock for each article.
        if ($reconcile === null) {
            try {
                $this->reconcile($models);
                $synced += $models->count();
                $bar->advance($models->count());

                return true;
            } catch (Throwable $exception) {
                if ($this->reportFailure($exception)) {
                    return false;
                }
            }
        }

        foreach ($models as $model) {
            try {
                if ($reconcile === null) {
                    $this->reconcile($model->newCollection([$model]));
                } else {
                    $reconcile($model);
                }
                $synced++;
            } catch (Throwable $exception) {
                if ($this->reportFailure($exception)) {
                    return false;
                }
            }
            $bar->advance();
        }

        return true;
    }

    /** @param  Collection<int, covariant Calendar|PublicInstitution|PublicMeeting|PublicNews|PublicPage>  $models */
    private function reconcile(Collection $models): void
    {
        [$in, $out] = $models->partition(fn ($model) => $model->shouldBeSearchable());
        $in->searchableSync();
        $out->unsearchableSync();
    }

    private function reportFailure(Throwable $exception): bool
    {
        $key = $exception::class.':'.$exception->getMessage();
        if (! isset($this->reported[$key])) {
            $this->reported[$key] = true;
            report($exception);
            $this->warn($exception->getMessage());
        }

        return $exception instanceof NetworkExceptionInterface
            || $exception instanceof HTTPStatus0Error
            || ($exception instanceof TypesenseClientError && $exception->getCode() >= 500);
    }
}
