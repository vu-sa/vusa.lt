<?php

namespace App\Services;

use App\Models\DailyListMetric;
use Illuminate\Support\Facades\DB;

class ListMetricService
{
    /**
     * Allowlist of every `collection` key passed to CollectionPage under resources/js/Pages.
     *
     * @var list<string>
     */
    public const array LISTS = [
        'agenda_items',
        'banners',
        'calendar',
        'documents',
        'duties',
        'dutyTypes',
        'eventTypes',
        'forms',
        'goals',
        'institutions',
        'institutionTypes',
        'knowledgeItems',
        'learningSteps',
        'mailingLists',
        'mailQueue',
        'meetings',
        'news',
        'notifications',
        'pages',
        'permissions',
        'problemCategories',
        'problems',
        'quickLinks',
        'reservations',
        'resourceCategories',
        'resources',
        'roles',
        'study-programs',
        'study-sets',
        'supportRequests',
        'surveys',
        'surveyTemplates',
        'tags',
        'tasks-mine',
        'tasks-tenant',
        'tenants',
        'users',
    ];

    /**
     * @var list<string>
     */
    public const array VIEWS = [
        'rows',
        'table',
        'preview',
        'cards',
    ];

    /**
     * Atomically record one open for today's (list, view) counter.
     */
    public function record(string $list, string $view): void
    {
        DailyListMetric::query()->upsert(
            [
                [
                    'date' => today()->toDateString(),
                    'list' => $list,
                    'view' => $view,
                    'opens' => 1,
                ],
            ],
            ['date', 'list', 'view'],
            ['opens' => DB::raw('opens + 1')],
        );
    }

    /**
     * Aggregate list opens per view over the last N days, highest total first.
     *
     * @return array{
     *     days: int,
     *     total: int,
     *     records: list<array{list: string, rows: int, table: int, preview: int, cards: int, total: int}>,
     * }
     */
    public function recent(int $days = 30): array
    {
        $startDate = today()->subDays($days - 1)->toDateString();

        $totals = DailyListMetric::query()
            ->select('list', 'view')
            ->selectRaw('SUM(opens) as opens')
            ->where('date', '>=', $startDate)
            ->groupBy('list', 'view')
            ->get();

        $byList = [];

        foreach ($totals as $row) {
            if (! in_array($row->view, self::VIEWS, true)) {
                continue;
            }

            $byList[$row->list] ??= [
                'list' => $row->list,
                'rows' => 0,
                'table' => 0,
                'preview' => 0,
                'cards' => 0,
                'total' => 0,
            ];

            $opens = (int) $row->opens;

            $byList[$row->list][$row->view] += $opens;
            $byList[$row->list]['total'] += $opens;
        }

        $records = array_values(array_filter(
            $byList,
            fn (array $entry): bool => $entry['total'] > 0,
        ));

        usort($records, static fn (array $a, array $b): int => [$b['total'], $a['list']] <=> [$a['total'], $b['list']]);

        return [
            'days' => $days,
            'total' => array_sum(array_column($records, 'total')),
            'records' => $records,
        ];
    }
}
