<?php

use App\Collections\NewsCollection;
use App\Models\ContentPart;
use App\Models\News;
use App\Models\Page;
use App\Models\PublicNews;
use App\Models\PublicPage;
use App\Models\Tenant;
use App\Services\ContentResolution\ResolutionContext;
use App\Services\ContentResolution\Resolvers\LinkListResolver;
use App\Services\ContentResolution\Resolvers\NewsBlockResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->mainTenant = Tenant::main();
    $this->unitTenant = Tenant::query()->where('alias', '!=', 'vusa')->firstOrFail();
});

test('NewsCollection::toPublicArray includes public_url without N+1 queries on tenant', function (): void {
    $first = News::factory()->create([
        'tenant_id' => $this->mainTenant->id,
        'permalink' => 'central-article',
        'lang' => 'lt',
        'draft' => false,
        'publish_time' => now()->subHours(2),
    ]);
    $second = News::factory()->create([
        'tenant_id' => $this->unitTenant->id,
        'permalink' => 'unit-article',
        'lang' => 'lt',
        'draft' => false,
        'publish_time' => now()->subHour(),
    ]);

    $collection = NewsCollection::getPublishedForTenant(null, 'lt', 5);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $items = $collection->toPublicArray();
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $tenantQueries = array_filter($queries, fn (array $q) => str_contains($q['query'], '"tenants"') || str_contains($q['query'], '`tenants`'));

    expect(count($tenantQueries))->toBeLessThanOrEqual(2);

    $urlsById = collect($items)->pluck('public_url', 'id');
    expect($urlsById[$first->id])->toBe($first->publicUrl())
        ->and($urlsById[$second->id])->toBe($second->publicUrl());
});

test('NewsBlockResolver exposes each article own tenant public_url for all-units blocks', function (): void {
    $unitNews = News::factory()->create([
        'tenant_id' => $this->unitTenant->id,
        'permalink' => 'mif-block-news',
        'lang' => 'lt',
        'draft' => false,
        'publish_time' => now()->subHour(),
    ]);

    $part = ContentPart::factory()->make([
        'id' => 1,
        'type' => 'news',
        'options' => ['tenantScope' => 'all', 'limit' => 4],
    ]);

    $resolved = app(NewsBlockResolver::class)->resolve(
        collect([1 => $part]),
        new ResolutionContext($this->mainTenant, 'lt', 'www'),
    );

    expect($resolved[1]['items'][0]['public_url'])->toBe($unitNews->publicUrl());
});

test('LinkListResolver builds news and page hrefs and public_url from each record own tenant', function (): void {
    $unitNews = News::factory()->create([
        'tenant_id' => $this->unitTenant->id,
        'permalink' => 'unit-link-news',
        'lang' => 'lt',
        'draft' => false,
        'publish_time' => now()->subHour(),
    ]);
    $unitPage = Page::factory()->create([
        'tenant_id' => $this->unitTenant->id,
        'permalink' => 'unit-link-page',
        'lang' => 'lt',
        'is_active' => true,
    ]);

    $newsPart = ContentPart::factory()->make([
        'id' => 1,
        'type' => 'link-list',
        'options' => ['source' => 'news', 'mode' => 'latest', 'tenantScope' => 'all', 'limit' => 4],
    ]);
    $pagesPart = ContentPart::factory()->make([
        'id' => 2,
        'type' => 'link-list',
        'options' => ['source' => 'pages', 'mode' => 'specific', 'pageIds' => [$unitPage->id]],
    ]);

    $resolved = app(LinkListResolver::class)->resolve(
        collect([1 => $newsPart, 2 => $pagesPart]),
        new ResolutionContext($this->mainTenant, 'lt', 'www'),
    );

    expect($resolved[1]['items'][0]['href'])->toBe($unitNews->publicUrl())
        ->and($resolved[1]['items'][0]['public_url'])->toBe($unitNews->publicUrl())
        ->and($resolved[2]['items'][0]['href'])->toBe($unitPage->publicUrl())
        ->and($resolved[2]['items'][0]['public_url'])->toBe($unitPage->publicUrl());
});

test('PublicNews and PublicPage search documents include public_url', function (): void {
    $news = News::factory()->create([
        'tenant_id' => $this->unitTenant->id,
        'permalink' => 'searchable-unit-news',
        'lang' => 'lt',
        'draft' => false,
        'publish_time' => now()->subHour(),
    ]);
    $page = Page::factory()->create([
        'tenant_id' => $this->unitTenant->id,
        'permalink' => 'searchable-unit-page',
        'lang' => 'lt',
        'is_active' => true,
    ]);

    $newsDoc = PublicNews::query()->withSearchableRelations()->findOrFail($news->id)->toSearchableArray();
    $pageDoc = PublicPage::query()->withSearchableRelations()->findOrFail($page->id)->toSearchableArray();

    expect($newsDoc['public_url'])->toBe($news->publicUrl())
        ->and($pageDoc['public_url'])->toBe($page->publicUrl());
});
