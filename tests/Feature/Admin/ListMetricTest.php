<?php

use App\Models\DailyListMetric;
use App\Models\Tenant;
use App\Services\ListMetricService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->service = app(ListMetricService::class);
});

describe('ListMetricService: Recording & Aggregation', function (): void {
    test('records and increments opens atomically in one query per call', function (): void {
        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $this->service->record('meetings', 'rows');
        $this->service->record('meetings', 'rows');
        $this->service->record('meetings', 'table');
        $this->service->record('pages', 'table');

        $recordedQueries = $queries;

        expect($recordedQueries)->toBe(4)
            ->and(DailyListMetric::query()->count())->toBe(3)
            ->and(DailyListMetric::query()->where([
                'date' => today()->toDateString(),
                'list' => 'meetings',
                'view' => 'rows',
            ])->value('opens'))->toBe(2)
            ->and(DailyListMetric::query()->where([
                'date' => today()->toDateString(),
                'list' => 'meetings',
                'view' => 'table',
            ])->value('opens'))->toBe(1)
            ->and(DailyListMetric::query()->where([
                'date' => today()->toDateString(),
                'list' => 'pages',
                'view' => 'table',
            ])->value('opens'))->toBe(1);
    });

    test('recent aggregates opens per list and view over the window, highest total first', function (): void {
        DailyListMetric::factory()->create([
            'date' => today()->subDays(31)->toDateString(),
            'list' => 'meetings',
            'view' => 'rows',
            'opens' => 99,
        ]);

        DailyListMetric::factory()->create([
            'date' => today()->subDays(2)->toDateString(),
            'list' => 'meetings',
            'view' => 'rows',
            'opens' => 4,
        ]);
        DailyListMetric::factory()->create([
            'date' => today()->toDateString(),
            'list' => 'meetings',
            'view' => 'rows',
            'opens' => 3,
        ]);
        DailyListMetric::factory()->create([
            'date' => today()->toDateString(),
            'list' => 'meetings',
            'view' => 'preview',
            'opens' => 2,
        ]);

        DailyListMetric::factory()->create([
            'date' => today()->toDateString(),
            'list' => 'resources',
            'view' => 'cards',
            'opens' => 12,
        ]);

        DailyListMetric::factory()->create([
            'date' => today()->toDateString(),
            'list' => 'pages',
            'view' => 'table',
            'opens' => 9,
        ]);

        $recent = $this->service->recent(30);

        expect($recent['days'])->toBe(30)
            ->and($recent['total'])->toBe(30)
            ->and($recent['records'])->toBe([
                ['list' => 'resources', 'rows' => 0, 'table' => 0, 'preview' => 0, 'cards' => 12, 'total' => 12],
                ['list' => 'meetings', 'rows' => 7, 'table' => 0, 'preview' => 2, 'cards' => 0, 'total' => 9],
                ['list' => 'pages', 'rows' => 0, 'table' => 9, 'preview' => 0, 'cards' => 0, 'total' => 9],
            ]);
    });

    test('recent returns empty records when no opens were recorded in the window', function (): void {
        DailyListMetric::factory()->create([
            'date' => today()->subDays(45)->toDateString(),
            'list' => 'meetings',
            'view' => 'rows',
            'opens' => 5,
        ]);

        expect($this->service->recent(30))->toBe([
            'days' => 30,
            'total' => 0,
            'records' => [],
        ]);
    });
});

describe('POST api.v1.admin.listMetrics.store', function (): void {
    test('rejects unauthenticated requests', function (): void {
        $this->postJson(route('api.v1.admin.listMetrics.store'), [
            'list' => 'meetings',
            'view' => 'rows',
        ])->assertUnauthorized();
    });

    test('allows any signed-in admin user to record an open and returns 204', function (): void {
        $tenant = Tenant::query()->first();
        $user = makeUser($tenant);

        asUser($user)->postJson(route('api.v1.admin.listMetrics.store'), [
            'list' => 'meetings',
            'view' => 'preview',
        ])->assertNoContent();

        asUser($user)->postJson(route('api.v1.admin.listMetrics.store'), [
            'list' => 'meetings',
            'view' => 'preview',
        ])->assertNoContent();

        expect(DailyListMetric::query()->where([
            'date' => today()->toDateString(),
            'list' => 'meetings',
            'view' => 'preview',
        ])->value('opens'))->toBe(2);
    });

    test('rejects unknown list or view values', function (array $payload, string $field): void {
        $tenant = Tenant::query()->first();
        $user = makeUser($tenant);

        asUser($user)->postJson(route('api.v1.admin.listMetrics.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        expect(DailyListMetric::query()->count())->toBe(0);
    })->with([
        'unknown list' => [['list' => 'unknown-collection', 'view' => 'rows'], 'list'],
        'unknown view' => [['list' => 'meetings', 'view' => 'kanban'], 'view'],
        'missing list' => [['view' => 'rows'], 'list'],
        'missing view' => [['list' => 'meetings'], 'view'],
    ]);
});

describe('Privacy & Allowlist Contract', function (): void {
    test('daily_list_metrics stores no actor, network or sub-day timestamp columns', function (): void {
        $columns = Schema::getColumnListing('daily_list_metrics');

        expect($columns)->toEqualCanonicalizing(['id', 'date', 'list', 'view', 'opens'])
            ->and($columns)->not->toContain('user_id')
            ->and($columns)->not->toContain('ip_address')
            ->and($columns)->not->toContain('user_agent')
            ->and($columns)->not->toContain('created_at')
            ->and($columns)->not->toContain('updated_at');
    });

    test('every static CollectionPage collection in resources/js/Pages is in ListMetricService::LISTS', function (): void {
        $found = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('js/Pages')));

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'vue') {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());

            if (preg_match_all('/<CollectionPage\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/', $contents, $tags) === 0) {
                continue;
            }

            foreach ($tags[1] as $attributes) {
                if (preg_match('/(?<![:\w-])collection=(["\'])([^"\']+)\1/', $attributes, $match) === 1) {
                    $found[] = $match[2];
                }
            }
        }

        $found = array_values(array_unique($found));
        $missing = array_values(array_diff($found, ListMetricService::LISTS));

        expect($found)->not->toBeEmpty()
            ->and($missing)->toBeEmpty('Add missing CollectionPage collection keys to ListMetricService::LISTS: '.implode(', ', $missing));
    });
});
