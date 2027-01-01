<?php

use App\Models\Calendar;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('services.umami.api_url', 'http://umami.test');
    config()->set('services.umami.website_id', 'test-website-id');
    config()->set('services.umami.username', 'api-user');
    config()->set('services.umami.password', 'secret');

    // The client caches both the token and the results; isolate every test.
    Cache::flush();
});

/**
 * @param  array<string, mixed>  $overrides
 */
function fakeUmami(array $overrides = []): void
{
    Http::fake(array_merge([
        'http://umami.test/api/auth/login' => Http::response(['token' => 'test-token']),
        'http://umami.test/api/websites/*/stats*' => Http::response([
            'pageviews' => 120, 'visitors' => 45, 'visits' => 60, 'bounces' => 12,
        ]),
        'http://umami.test/api/websites/*/pageviews*' => Http::response([
            'pageviews' => [['x' => '2026-07-25 00:00:00', 'y' => 70], ['x' => '2026-07-26 00:00:00', 'y' => 50]],
            'sessions' => [['x' => '2026-07-25 00:00:00', 'y' => 25], ['x' => '2026-07-26 00:00:00', 'y' => 20]],
        ]),
        'http://umami.test/api/websites/*/metrics*' => Http::response([
            ['x' => '/lt', 'y' => 80],
            ['x' => '/lt/naujienos', 'y' => 40],
        ]),
    ], $overrides));
}

test('requires authentication', function (): void {
    $tenant = Tenant::query()->first();

    $this->getJson(route('api.v1.admin.analytics.overview', ['tenant_id' => $tenant->id]))
        ->assertStatus(401);
});

test('returns tenant-scoped totals, series and top pages', function (): void {
    fakeUmami();

    $tenant = Tenant::query()->first();
    $user = makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);

    $response = asUser($user)->getJson(
        route('api.v1.admin.analytics.overview', ['tenant_id' => $tenant->id])
    );

    $response->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.available', true)
        ->assertJsonPath('data.period', '30d')
        ->assertJsonPath('data.totals.pageviews', 120)
        ->assertJsonPath('data.totals.visitors', 45)
        ->assertJsonPath('data.series.0.date', '2026-07-25 00:00:00')
        ->assertJsonPath('data.series.0.pageviews', 70)
        ->assertJsonPath('data.series.0.visitors', 25)
        ->assertJsonPath('data.topPages.0.path', '/lt')
        ->assertJsonPath('data.topPages.0.views', 80);
});

test('scopes the upstream request to the tenant hostname', function (): void {
    fakeUmami();

    $tenant = Tenant::query()->first();
    $user = makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);

    asUser($user)->getJson(route('api.v1.admin.analytics.overview', ['tenant_id' => $tenant->id]))
        ->assertSuccessful();

    // v3 spelling: `hostname=`. v2's `host=` is silently ignored and would return
    // unfiltered, cross-tenant totals.
    Http::assertSent(fn ($request) => str_contains($request->url(), '/stats')
        && $request['hostname'] === $tenant->publicHostname());
});

test('leaves the scraper countries out of every upstream request', function (): void {
    fakeUmami();

    $tenant = Tenant::query()->first();
    $user = makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);

    asUser($user)->getJson(route('api.v1.admin.analytics.overview', ['tenant_id' => $tenant->id]))
        ->assertSuccessful();

    $requests = Http::recorded(fn ($request) => str_contains($request->url(), '/api/websites/'));

    expect($requests)->not->toBeEmpty()
        ->and($requests->every(fn (array $pair) => $pair[0]['country'] === 'neq.SG,CN'))->toBeTrue();
});

test('forbids reading a tenant the user does not manage', function (): void {
    fakeUmami();

    $ownTenant = Tenant::query()->first();
    $otherTenant = Tenant::query()->where('id', '!=', $ownTenant->id)->first();

    $user = makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $ownTenant);

    asUser($user)->getJson(
        route('api.v1.admin.analytics.overview', ['tenant_id' => $otherTenant->id])
    )->assertStatus(403);
});

test('reports unavailable instead of failing when umami is down', function (): void {
    fakeUmami([
        'http://umami.test/api/websites/*/stats*' => Http::response(null, 500),
    ]);

    $tenant = Tenant::query()->first();
    $user = makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);

    asUser($user)->getJson(route('api.v1.admin.analytics.overview', ['tenant_id' => $tenant->id]))
        ->assertSuccessful()
        ->assertJsonPath('data.available', false)
        ->assertJsonPath('data.totals', null)
        ->assertJsonPath('data.series', []);
});

test('reports unavailable when the api is not configured', function (): void {
    config()->set('services.umami.api_url', null);

    $tenant = Tenant::query()->first();
    $user = makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);

    asUser($user)->getJson(route('api.v1.admin.analytics.overview', ['tenant_id' => $tenant->id]))
        ->assertSuccessful()
        ->assertJsonPath('data.available', false);

    Http::assertNothingSent();
});

test('re-authenticates once when the cached token has expired', function (): void {
    $statsCalls = 0;

    Http::fake([
        'http://umami.test/api/auth/login' => Http::response(['token' => 'test-token']),
        'http://umami.test/api/websites/*/stats*' => function () use (&$statsCalls) {
            $statsCalls++;

            // Expired token on the first attempt, success after re-auth.
            return $statsCalls === 1
                ? Http::response(null, 401)
                : Http::response(['pageviews' => 5, 'visitors' => 2, 'visits' => 3, 'bounces' => 1]);
        },
        'http://umami.test/api/websites/*/pageviews*' => Http::response(['pageviews' => [], 'sessions' => []]),
        'http://umami.test/api/websites/*/metrics*' => Http::response([]),
    ]);

    $tenant = Tenant::query()->first();
    $user = makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);

    asUser($user)->getJson(route('api.v1.admin.analytics.overview', ['tenant_id' => $tenant->id]))
        ->assertSuccessful()
        ->assertJsonPath('data.available', true)
        ->assertJsonPath('data.totals.pageviews', 5);

    expect($statsCalls)->toBe(2);
});

test('rejects an unknown period', function (): void {
    $tenant = Tenant::query()->first();
    $user = makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);

    asUser($user)->getJson(
        route('api.v1.admin.analytics.overview', ['tenant_id' => $tenant->id, 'period' => 'forever'])
    )->assertStatus(422);
});

describe('content analytics', function (): void {
    test('returns lifetime views for a news article', function (): void {
        fakeUmami();

        $tenant = Tenant::query()->first();
        $news = News::factory()->create([
            'tenant_id' => $tenant->id,
            'lang' => 'lt',
            'permalink' => 'testine-naujiena',
        ]);

        asUser(makeAdminUser($tenant))->getJson(
            route('api.v1.admin.analytics.content', ['type' => 'news', 'id' => $news->id])
        )
            ->assertSuccessful()
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.paths.0', '/lt/naujiena/testine-naujiena')
            ->assertJsonPath('data.totals.pageviews', 120)
            ->assertJsonPath('data.dataSince', '2026-07-26');
    });

    test('uses the english url segment for english news', function (): void {
        fakeUmami();

        $tenant = Tenant::query()->first();
        $news = News::factory()->create([
            'tenant_id' => $tenant->id,
            'lang' => 'en',
            'permalink' => 'a-news-item',
        ]);

        asUser(makeAdminUser($tenant))->getJson(
            route('api.v1.admin.analytics.content', ['type' => 'news', 'id' => $news->id])
        )->assertJsonPath('data.paths.0', '/en/news/a-news-item');
    });

    test('builds the page path without a news segment', function (): void {
        fakeUmami();

        $tenant = Tenant::query()->first();
        $page = Page::factory()->create([
            'tenant_id' => $tenant->id,
            'lang' => 'lt',
            'permalink' => 'apie-mus/kontaktai',
        ]);

        asUser(makeAdminUser($tenant))->getJson(
            route('api.v1.admin.analytics.content', ['type' => 'page', 'id' => $page->id])
        )->assertJsonPath('data.paths.0', '/lt/apie-mus/kontaktai');
    });

    test('scopes the upstream query to that single path', function (): void {
        fakeUmami();

        $tenant = Tenant::query()->first();
        $news = News::factory()->create([
            'tenant_id' => $tenant->id,
            'lang' => 'lt',
            'permalink' => 'testine-naujiena',
        ]);

        asUser(makeAdminUser($tenant))->getJson(
            route('api.v1.admin.analytics.content', ['type' => 'news', 'id' => $news->id])
        )->assertSuccessful();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/stats')
            && $request['path'] === '/lt/naujiena/testine-naujiena'
            && $request['hostname'] === $tenant->publicHostname());
    });

    test('forbids reading content the user cannot edit', function (): void {
        fakeUmami();

        $tenant = Tenant::query()->first();
        $news = News::factory()->create(['tenant_id' => $tenant->id, 'lang' => 'lt', 'permalink' => 'x']);

        // A user with no roles at all has no update ability on this news item.
        asUser(makeTenantUser(null, $tenant))->getJson(
            route('api.v1.admin.analytics.content', ['type' => 'news', 'id' => $news->id])
        )->assertStatus(403);
    });

    test('rejects an arbitrary model type', function (): void {
        $tenant = Tenant::query()->first();

        asUser(makeAdminUser($tenant))->getJson(
            route('api.v1.admin.analytics.content', ['type' => 'user', 'id' => 1])
        )->assertStatus(422);
    });

    test('reports unavailable for content without a permalink', function (): void {
        fakeUmami();

        $tenant = Tenant::query()->first();

        // A null permalink is not indexable, so skip the search sync for this edge case.
        $news = News::withoutSyncingToSearch(
            fn () => News::factory()->create(['tenant_id' => $tenant->id, 'lang' => 'lt', 'permalink' => null])
        );

        asUser(makeAdminUser($tenant))->getJson(
            route('api.v1.admin.analytics.content', ['type' => 'news', 'id' => $news->id])
        )
            ->assertSuccessful()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.paths', []);

        Http::assertNothingSent();
    });
});

/**
 * Metrics answer per `type`, so channel, referrer and path rows can be told apart.
 *
 * @param  array<string, list<array{x: string, y: int}>>  $byType
 */
function fakeUmamiMetrics(array $byType): void
{
    fakeUmami([
        'http://umami.test/api/websites/*/metrics*' => fn ($request) => Http::response($byType[$request['type']] ?? []),
    ]);
}

describe('traffic sources and top pages', function (): void {
    test('returns channels and referrers for the tenant', function (): void {
        fakeUmamiMetrics([
            'channel' => [['x' => 'organicSocial', 'y' => 30], ['x' => 'direct', 'y' => 10]],
            'referrer' => [['x' => 'facebook.com', 'y' => 25], ['x' => '', 'y' => 9]],
        ]);

        $tenant = Tenant::query()->first();

        asUser(makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant))
            ->getJson(route('api.v1.admin.analytics.overview', ['tenant_id' => $tenant->id]))
            ->assertSuccessful()
            ->assertJsonPath('data.sources.channels.0', ['channel' => 'organicSocial', 'visitors' => 30])
            // A blank referrer is direct traffic, already counted in channels.
            ->assertJsonCount(1, 'data.sources.referrers')
            ->assertJsonPath('data.sources.referrers.0.domain', 'facebook.com');
    });

    test('links a top page to the record it shows when the user may edit it', function (): void {
        $tenant = Tenant::query()->first();
        $news = News::factory()->create(['tenant_id' => $tenant->id, 'lang' => 'lt', 'permalink' => 'populiari']);

        fakeUmamiMetrics(['path' => [['x' => '/lt/naujiena/populiari', 'y' => 50], ['x' => '/lt', 'y' => 20], ['x' => '/lt/dokumentai', 'y' => 5]]]);

        asUser(makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant))
            ->getJson(route('api.v1.admin.analytics.overview', ['tenant_id' => $tenant->id]))
            ->assertSuccessful()
            ->assertJsonPath('data.topPages.0.title', $news->title)
            ->assertJsonPath('data.topPages.0.editUrl', route('news.edit', $news->id))
            ->assertJsonPath('data.topPages.0.kind', 'news')
            ->assertJsonPath('data.topPages.1.kind', 'home')
            ->assertJsonPath('data.topPages.2.kind', 'other')
            ->assertJsonPath('data.topPages.1.title', null)
            ->assertJsonPath('data.topPages.1.editUrl', null);
    });
});

describe('content analytics over time', function (): void {
    test('counts both language versions of a calendar event together', function (): void {
        fakeUmami();

        $event = Calendar::factory()->create([
            'tenant_id' => Tenant::main()->id,
            'date' => '2026-12-20 18:00',
            'permalink' => ['lt' => 'kaledinis-renginys', 'en' => 'christmas-event'],
        ]);

        asUser(makeAdminUser(Tenant::main()))
            ->getJson(route('api.v1.admin.analytics.content', ['type' => 'calendar', 'id' => $event->id]))
            ->assertSuccessful()
            ->assertJsonPath('data.available', true)
            ->assertJsonCount(2, 'data.paths');

        // One request for both: Umami reads a comma-separated value as "any of".
        Http::assertSent(fn ($request) => str_contains($request->url(), '/stats')
            && substr_count((string) $request['path'], ',') === 1
            && str_contains((string) $request['path'], 'kaledinis-renginys')
            && str_contains((string) $request['path'], 'christmas-event'));
    });

    test('counts content published since tracking began in full', function (): void {
        fakeUmami();

        $tenant = Tenant::query()->first();
        $news = News::factory()->create([
            'tenant_id' => $tenant->id, 'lang' => 'lt', 'permalink' => 'nauja', 'publish_time' => now()->subDays(20),
        ]);

        asUser(makeAdminUser($tenant))
            ->getJson(route('api.v1.admin.analytics.content', ['type' => 'news', 'id' => $news->id]))
            ->assertSuccessful()
            ->assertJsonPath('data.partial', false)
            ->assertJsonPath('data.since', now()->subDays(20)->toDateString());
    });

    test('marks the total of content older than tracking as partial', function (): void {
        fakeUmami();

        $tenant = Tenant::query()->first();
        $news = News::factory()->create([
            'tenant_id' => $tenant->id, 'lang' => 'lt', 'permalink' => 'sena', 'publish_time' => '2025-01-10 10:00',
        ]);

        asUser(makeAdminUser($tenant))
            ->getJson(route('api.v1.admin.analytics.content', ['type' => 'news', 'id' => $news->id]))
            ->assertSuccessful()
            ->assertJsonPath('data.partial', true)
            ->assertJsonPath('data.since', '2026-07-26');
    });
});

describe('list view counts', function (): void {
    test('returns 30-day views per record from one call per site', function (): void {
        $tenant = Tenant::query()->first();
        $read = News::factory()->create(['tenant_id' => $tenant->id, 'lang' => 'lt', 'permalink' => 'skaitoma']);
        $unread = News::factory()->create(['tenant_id' => $tenant->id, 'lang' => 'lt', 'permalink' => 'neskaitoma']);

        fakeUmamiMetrics(['path' => [['x' => '/lt/naujiena/skaitoma', 'y' => 42]]]);

        asUser(makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant))
            ->getJson(route('api.v1.admin.analytics.views', ['type' => 'news', 'ids' => [$read->id, $unread->id]]))
            ->assertSuccessful()
            ->assertJsonPath('data.available', true)
            ->assertJsonPath("data.views.{$read->id}", 42)
            // The site's list was complete, so a missing path really had no views.
            ->assertJsonPath("data.views.{$unread->id}", 0);

        Http::assertSentCount(2); // login + one metrics call
    });

    test('leaves out records the user may not edit', function (): void {
        $ownTenant = Tenant::query()->first();
        $otherTenant = Tenant::query()->where('id', '!=', $ownTenant->id)->first();
        $own = News::factory()->create(['tenant_id' => $ownTenant->id, 'lang' => 'lt', 'permalink' => 'sava']);
        $foreign = News::factory()->create(['tenant_id' => $otherTenant->id, 'lang' => 'lt', 'permalink' => 'svetima']);

        fakeUmamiMetrics(['path' => []]);

        $response = asUser(makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $ownTenant))
            ->getJson(route('api.v1.admin.analytics.views', ['type' => 'news', 'ids' => [$own->id, $foreign->id]]))
            ->assertSuccessful();

        expect($response->json('data.views'))->toHaveKey((string) $own->id)->not->toHaveKey((string) $foreign->id);
    });

    test('says unknown, not zero, when the site list was cut off', function (): void {
        $tenant = Tenant::query()->first();
        $news = News::factory()->create(['tenant_id' => $tenant->id, 'lang' => 'lt', 'permalink' => 'uz-ribos']);

        $fullList = array_map(fn (int $i): array => ['x' => "/lt/puslapis-{$i}", 'y' => 5], range(1, 1000));
        fakeUmamiMetrics(['path' => $fullList]);

        asUser(makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant))
            ->getJson(route('api.v1.admin.analytics.views', ['type' => 'news', 'ids' => [$news->id]]))
            ->assertSuccessful()
            ->assertJsonPath("data.views.{$news->id}", null);
    });

    test('requires authentication', function (): void {
        $this->getJson(route('api.v1.admin.analytics.views', ['type' => 'news', 'ids' => [1]]))->assertStatus(401);
    });

    test('rejects more ids than one list page', function (): void {
        $tenant = Tenant::query()->first();

        asUser(makeAdminUser($tenant))
            ->getJson(route('api.v1.admin.analytics.views', ['type' => 'news', 'ids' => range(1, 101)]))
            ->assertStatus(422);
    });
});

test('serves stale umami overview while refreshing after the response and preserves it when refresh fails', function (): void {
    $tenant = Tenant::query()->first();
    $user = makeTenantUser(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);
    $url = route('api.v1.admin.analytics.overview', ['tenant_id' => $tenant->id]);

    $this->travelTo('2026-08-10 12:00:00');
    fakeUmami();

    asUser($user)->getJson($url)
        ->assertSuccessful()
        ->assertJsonPath('data.totals.pageviews', 120);

    // Move into the stale-while-revalidate window (past 10m fresh, within 60m stale).
    $this->travel(15)->minutes();
    Http::swap(new Factory);
    Http::fake([
        'http://umami.test/api/auth/login' => Http::response(['token' => 'test-token']),
        'http://umami.test/api/websites/*/stats*' => Http::response(null, 500),
        'http://umami.test/api/websites/*/pageviews*' => Http::response(['pageviews' => [], 'sessions' => []]),
        'http://umami.test/api/websites/*/metrics*' => Http::response([]),
    ]);

    // First stale request returns the cached 120 and defers a failing refresh; stale data is preserved.
    asUser($user)->getJson($url)
        ->assertSuccessful()
        ->assertJsonPath('data.totals.pageviews', 120);

    // Next request still sees the preserved 120 rather than blanking the dashboard.
    asUser($user)->getJson($url)
        ->assertSuccessful()
        ->assertJsonPath('data.totals.pageviews', 120);

    // Once Umami recovers, the deferred refresh updates the cached value for subsequent requests.
    $this->travel(15)->minutes();
    Http::swap(new Factory);
    fakeUmami([
        'http://umami.test/api/websites/*/stats*' => Http::response([
            'pageviews' => 450,
            'visitors' => 80,
            'visits' => 95,
            'bounces' => 10,
            'totaltime' => 9000,
        ]),
    ]);

    asUser($user)->getJson($url)
        ->assertSuccessful()
        ->assertJsonPath('data.totals.pageviews', 120);

    asUser($user)->getJson($url)
        ->assertSuccessful()
        ->assertJsonPath('data.totals.pageviews', 450);
});
