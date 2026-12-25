<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\GetTenantsForUpserts;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\Admin\AnalyticsContentRequest;
use App\Http\Requests\Api\Admin\AnalyticsOverviewRequest;
use App\Http\Requests\Api\Admin\AnalyticsViewsRequest;
use App\Models\Calendar;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\Services\UmamiClient;
use App\Support\Analytics\ContentPublicPaths;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

/**
 * Tenant-scoped page-view statistics for the Svetainė dashboard.
 *
 * Reads from the self-hosted Umami instance, scoped to a single tenant by its public
 * hostname (each tenant site is its own subdomain, and Umami records the hostname on
 * every event).
 */
class AnalyticsApiController extends ApiController
{
    /** @var array<string, class-string<News|Page|Calendar>> */
    private const array MODELS = [
        'news' => News::class,
        'page' => Page::class,
        'calendar' => Calendar::class,
    ];

    /** @var array<class-string, string> */
    private const array EDIT_ROUTES = [
        News::class => 'news.edit',
        Page::class => 'pages.edit',
        Calendar::class => 'calendar.edit',
    ];

    private const int LIST_VIEWS_DAYS = 30;

    /** @var array<string, int> Supported periods, in days back from today. */
    public const array PERIODS = [
        '7d' => 7,
        '30d' => 30,
        '12m' => 365,
    ];

    public function __construct(
        protected UmamiClient $umami,
        protected ModelAuthorizer $authorizer,
    ) {}

    public function overview(AnalyticsOverviewRequest $request): JsonResponse
    {
        $actor = $this->requireAuth($request);

        $validated = $request->validated();

        $this->authorize('viewAny', Page::class);

        $tenant = Tenant::query()->findOrFail($validated['tenant_id']);

        /**
         * The `viewAny` check above only proves the user may see *some* site content — it
         * says nothing about *this* tenant. Without this second check any authenticated
         * user could read any tenant's analytics by changing tenant_id.
         */
        $manageableTenantIds = GetTenantsForUpserts::execute($actor, 'pages.update.padalinys', $this->authorizer)
            ->pluck('id');

        if (! $manageableTenantIds->contains($tenant->id)) {
            return $this->jsonForbidden();
        }

        $period = $validated['period'] ?? '30d';

        $overview = $this->umami->overview(
            $tenant->publicHostname(),
            now()->subDays(self::PERIODS[$period])->startOfDay(),
            now()->endOfDay(),
        );

        /**
         * A null overview means Umami is unconfigured or unreachable. That is not an error
         * the coordinator can act on, so return an explicit "no data" payload and let the
         * dashboard render an empty state instead of a failed request.
         */
        if ($overview === null) {
            return $this->jsonSuccess([
                'available' => false,
                'period' => $period,
                'hostname' => $tenant->publicHostname(),
                'totals' => null,
                'series' => [],
                'topPages' => [],
                'sources' => ['channels' => [], 'referrers' => []],
            ]);
        }

        return $this->jsonSuccess([
            'available' => true,
            'period' => $period,
            'hostname' => $tenant->publicHostname(),
            ...$overview,
            'topPages' => $this->withRecords($tenant, $overview['topPages'], $actor),
        ]);
    }

    /**
     * Traffic for one record since it was published, for its edit page.
     *
     * Takes a model type and id rather than a path: the URLs are derived from the record
     * here, so nobody can ask for traffic on an arbitrary URL, and authorization is the
     * record's own `update` policy — the same one that gates the edit page.
     */
    public function content(AnalyticsContentRequest $request): JsonResponse
    {
        $this->requireAuth($request);

        $validated = $request->validated();

        $model = $this->findContent($validated['type'], (int) $validated['id']);

        $this->authorize('update', $model);

        $dataSince = Carbon::parse(config('services.umami.data_since'))->startOfDay();
        $publishedAt = $this->publishedAt($model);
        $since = $publishedAt->max($dataSince);
        $target = ContentPublicPaths::for($model);

        $unavailable = [
            'available' => false,
            'paths' => $target['paths'] ?? [],
            'totals' => null,
            'series' => [],
            'sources' => ['channels' => [], 'referrers' => []],
            'since' => $since->toDateString(),
            'dataSince' => $dataSince->toDateString(),
            'partial' => $publishedAt->lt($dataSince),
        ];

        if ($target === null) {
            return $this->jsonSuccess($unavailable);
        }

        $stats = $this->umami->contentStats($target['hostname'], $target['paths'], $since, now()->endOfDay());

        if ($stats === null) {
            return $this->jsonSuccess($unavailable);
        }

        return $this->jsonSuccess([
            ...$unavailable,
            'available' => true,
            'totals' => $stats['totals'],
            'series' => $stats['series'],
            'sources' => $stats['sources'],
        ]);
    }

    /**
     * Views in the last 30 days for a page of content rows, in one call per site.
     *
     * Rows the actor may not edit are left out, the same boundary as the edit page's card.
     * A null count means the record is outside a truncated top-pages list: unknown, not zero.
     */
    public function views(AnalyticsViewsRequest $request): JsonResponse
    {
        $actor = $this->requireAuth($request);

        $validated = $request->validated();
        $modelClass = self::MODELS[$validated['type']];

        $this->authorize('viewAny', $modelClass);

        $start = now()->subDays(self::LIST_VIEWS_DAYS)->startOfDay();
        $end = now()->endOfDay();

        $targets = $modelClass::query()
            ->whereIn('id', $validated['ids'])
            ->get()
            ->filter(fn (News|Page|Calendar $model): bool => $actor->can('update', $model))
            ->mapWithKeys(fn (News|Page|Calendar $model): array => [$model->id => ContentPublicPaths::for($model)])
            ->filter();

        $views = [];
        $available = $this->umami->isConfigured();

        foreach ($targets->groupBy('hostname', preserveKeys: true) as $hostname => $group) {
            $site = $this->umami->pathViews((string) $hostname, $start, $end);

            if ($site === null) {
                $available = false;

                continue;
            }

            foreach ($group as $id => $target) {
                $views[$id] = $this->sumViews($target['paths'], $site);
            }
        }

        return $this->jsonSuccess([
            'available' => $available,
            'days' => self::LIST_VIEWS_DAYS,
            'views' => (object) $views,
        ]);
    }

    /**
     * @param  list<string>  $paths
     * @param  array{views: array<string, int>, complete: bool}  $site
     */
    private function sumViews(array $paths, array $site): ?int
    {
        $total = 0;

        foreach ($paths as $path) {
            if (! array_key_exists($path, $site['views']) && ! $site['complete']) {
                return null;
            }

            $total += $site['views'][$path] ?? 0;
        }

        return $total;
    }

    /**
     * @param  list<array{path: string, views: int}>  $topPages
     * @return list<array{path: string, views: int, kind: 'home'|'news'|'page'|'event'|'other', title: string|null, editUrl: string|null}>
     */
    private function withRecords(Tenant $tenant, array $topPages, User $actor): array
    {
        $rows = [];

        foreach ($topPages as $page) {
            $record = ContentPublicPaths::recordFor($tenant, $page['path']);

            $rows[] = [
                'path' => $page['path'],
                'views' => $page['views'],
                'kind' => match (true) {
                    $record instanceof News => 'news',
                    $record instanceof Page => 'page',
                    $record instanceof Calendar => 'event',
                    in_array(trim($page['path'], '/'), ['', 'lt', 'en'], true) => 'home',
                    default => 'other',
                },
                'title' => $record === null ? null : $this->titleOf($record),
                'editUrl' => $record !== null && $actor->can('update', $record) ? route(self::EDIT_ROUTES[$record::class], $record->id) : null,
            ];
        }

        return $rows;
    }

    private function titleOf(News|Page|Calendar $record): string
    {
        return $record instanceof Calendar
            ? (string) $record->getTranslation('title', app()->getLocale())
            : (string) $record->title;
    }

    private function findContent(string $type, int $id): News|Page|Calendar
    {
        return self::MODELS[$type]::query()->findOrFail($id);
    }

    private function publishedAt(News|Page|Calendar $model): Carbon
    {
        $date = $model instanceof News ? ($model->publish_time ?? $model->created_at) : $model->created_at;

        return Carbon::parse($date)->startOfDay();
    }
}
