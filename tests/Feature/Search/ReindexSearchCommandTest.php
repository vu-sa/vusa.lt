<?php

use App\Models\Page;
use App\Models\PublicPage;
use App\Models\Tenant;
use App\Services\Typesense\SearchProfiles;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Laravel\Scout\Events\ModelsImported;
use Typesense\Client;
use Typesense\Collection;
use Typesense\Exceptions\ObjectNotFound;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    usesTypesense();
    config(['scout.prefix' => config('scout.prefix').'reindex_'.Str::random(10).'_']);

    Artisan::registerCommand(new ClosureCommand('typesense:apply-search-config', fn (): int => 0));
});

afterEach(function (): void {
    $client = app(Client::class);

    foreach ([Page::class, PublicPage::class] as $model) {
        try {
            $client->collections[(new $model)->searchableAs()]->delete();
        } catch (ObjectNotFound) {
        }
    }
});

/** @param  list<array<string, mixed>>|null  $fields */
function reindexPageCollection(?array $fields = null): Collection
{
    $schema = config('scout.typesense.model-settings.'.Page::class.'.collection-schema');
    $schema['fields'] = $fields ?? $schema['fields'];
    $name = (new Page)->searchableAs();
    $client = app(Client::class);
    $client->collections->create(['name' => $name, 'metadata' => ['reindex_test' => true], ...$schema]);

    return $client->collections[$name];
}

function reindexPageFixture(string $title): Page
{
    return Page::factory()->inactive()->for(Tenant::query()->firstOrFail())->create(['title' => $title, 'lang' => 'lt']);
}

test('creates a missing collection and imports its documents', function (): void {
    $page = Page::factory()->inactive()->for(Tenant::query()->firstOrFail())
        ->createQuietly(['title' => 'First indexed page', 'lang' => 'lt']);

    $this->artisan('search:reindex', ['model' => 'Page'])
        ->expectsOutputToContain('create collection')
        ->assertSuccessful();

    $collection = app(Client::class)->collections[$page->searchableAs()];
    expect($collection->documents[(string) $page->id]->retrieve()['title'])->toBe('First indexed page');
});

test('refreshes documents without recreating a collection whose schema matches', function (): void {
    $collection = reindexPageCollection();
    $before = $collection->retrieve();
    $page = reindexPageFixture('Original title');
    Page::withoutSyncingToSearch(fn () => $page->update(['title' => 'Refreshed title']));

    $this->artisan('search:reindex', ['model' => 'Page'])
        ->expectsOutputToContain('schema unchanged')
        ->assertSuccessful();

    $after = $collection->retrieve();
    expect($after['created_at'])->toBe($before['created_at'])
        ->and($after['metadata'])->toBe($before['metadata'])
        ->and($collection->documents[(string) $page->id]->retrieve()['title'])->toBe('Refreshed title')
        ->and(Cache::get(SearchProfiles::cacheKey('pages')))->toBe(SearchProfiles::VERSION);
});

test('imports values before adding a required searchable field in place', function (): void {
    $fields = config('scout.typesense.model-settings.'.Page::class.'.collection-schema.fields');
    $collection = reindexPageCollection(array_values(array_filter($fields, fn (array $field): bool => $field['name'] !== 'title')));
    $page = reindexPageFixture('Backfilled quasar');
    $id = (string) $page->id;
    $document = $collection->documents[$id]->retrieve();
    unset($document['title']);
    $collection->documents[$id]->delete();
    $collection->documents->upsert($document);
    $collection->documents->upsert([...$document, 'id' => 'stale-without-title']);

    $this->artisan('search:reindex', ['model' => 'Page'])
        ->expectsOutputToContain('add title')
        ->assertSuccessful();

    $result = $collection->documents->search(['q' => 'quasar', 'query_by' => 'title']);
    expect($result['hits'][0]['document']['id'])->toBe($id)
        ->and($collection->retrieve()['metadata'])->toBe(['reindex_test' => true]);
});

test('updates a facet and removes a retired required field in place', function (): void {
    $fields = config('scout.typesense.model-settings.'.Page::class.'.collection-schema.fields');
    $fields = array_map(fn (array $field): array => $field['name'] === 'lang' ? [...$field, 'facet' => false] : $field, $fields);
    $fields[] = ['name' => 'retired', 'type' => 'string'];
    $collection = reindexPageCollection($fields);
    $page = Page::factory()->inactive()->for(Tenant::query()->firstOrFail())->createQuietly(['title' => 'Faceted page', 'lang' => 'lt']);

    $this->artisan('search:reindex', ['model' => 'Page'])
        ->expectsOutputToContain('change lang; remove retired')
        ->assertSuccessful();

    $live = $collection->retrieve();
    $fields = collect($live['fields'])->keyBy('name');
    expect($fields['lang']['facet'])->toBeTrue()
        ->and($fields->has('retired'))->toBeFalse()
        ->and($collection->documents[(string) $page->id]->retrieve()['title'])->toBe('Faceted page')
        ->and($live['metadata'])->toBe(['reindex_test' => true]);
});

test('recreates a collection when a field type changes', function (): void {
    $fields = config('scout.typesense.model-settings.'.Page::class.'.collection-schema.fields');
    $fields = array_map(fn (array $field): array => $field['name'] === 'tenant_id' ? [...$field, 'type' => 'int64'] : $field, $fields);
    $collection = reindexPageCollection($fields);
    $page = reindexPageFixture('Recreated page');

    $this->artisan('search:reindex', ['model' => 'Page'])
        ->expectsOutputToContain('field type changed for tenant_id')
        ->assertSuccessful();

    $live = $collection->retrieve();
    expect($live)->not->toHaveKey('metadata')
        ->and(collect($live['fields'])->firstWhere('name', 'tenant_id')['type'])->toBe('int32')
        ->and($collection->documents[(string) $page->id]->retrieve()['title'])->toBe('Recreated page');
});

test('prunes soft-deleted rows and keeps a searchable row written after the import batch', function (): void {
    $collection = reindexPageCollection();
    reindexPageFixture('Already searchable');
    $stale = reindexPageFixture('Soft deleted');
    $staleId = (string) $stale->id;
    Page::withoutSyncingToSearch(fn () => $stale->delete());
    expect($collection->documents[$staleId]->retrieve()['id'])->toBe($staleId);

    $lateId = null;
    Event::listen(ModelsImported::class, function () use ($collection, &$lateId): void {
        $page = reindexPageFixture('Saved during import');
        $lateId = (string) $page->id;
        $collection->documents[$lateId]->update(['title' => 'Written directly after the import batch']);
    });

    $this->artisan('search:reindex', ['model' => 'Page'])->assertSuccessful();

    expect($lateId)->not->toBeNull()
        ->and($collection->documents[$lateId]->retrieve()['title'])->toBe('Written directly after the import batch')
        ->and(fn () => $collection->documents[$staleId]->retrieve())->toThrow(ObjectNotFound::class);
});

test('keeps old documents and readiness when Typesense rejects the import', function (): void {
    $fields = config('scout.typesense.model-settings.'.Page::class.'.collection-schema.fields');
    $fields[] = ['name' => 'legacy_required', 'type' => 'string'];
    config(['scout.typesense.model-settings.'.Page::class.'.collection-schema.fields' => $fields]);
    $collection = reindexPageCollection($fields);
    $page = Page::factory()->inactive()->for(Tenant::query()->firstOrFail())
        ->createQuietly(['title' => 'Database title', 'lang' => 'lt']);
    $document = [...$page->toSearchableArray(), 'id' => 'stale-document', 'title' => 'Old document', 'legacy_required' => 'value'];
    $collection->documents->upsert($document);
    $cacheKey = SearchProfiles::cacheKey('pages');
    Cache::forever($cacheKey, 123);

    $this->artisan('search:reindex', ['model' => 'Page'])
        ->expectsOutputToContain('Error importing document')
        ->assertFailed();

    expect($collection->documents['stale-document']->retrieve()['title'])->toBe('Old document')
        ->and(Cache::get($cacheKey))->toBe(123);
});

test('rejects unknown searchable model names', function (): void {
    $this->artisan('search:reindex', ['model' => 'UnknownModel'])
        ->expectsOutputToContain('Unknown searchable model: UnknownModel')
        ->assertFailed();
});

test('previews changes without writing and resolves the agenda item basename', function (): void {
    $collection = reindexPageCollection();
    $page = reindexPageFixture('Indexed title');
    Page::withoutSyncingToSearch(fn () => $page->update(['title' => 'Database title']));
    $cacheKey = SearchProfiles::cacheKey('pages');
    $before = $collection->retrieve();

    $this->artisan('search:reindex', ['model' => 'Page', '--dry-run' => true, '--fresh' => true])
        ->expectsOutputToContain('recreate collection (--fresh was requested)')
        ->doesntExpectOutputToContain('Re-applying Typesense search config')
        ->assertSuccessful();
    $this->artisan('search:reindex', ['model' => 'AgendaItem', '--dry-run' => true])
        ->expectsOutputToContain('agenda_items: create collection')
        ->assertSuccessful();

    expect($collection->retrieve())->toBe($before)
        ->and($collection->documents[(string) $page->id]->retrieve()['title'])->toBe('Indexed title')
        ->and(Cache::has($cacheKey))->toBeFalse();
    $agendaItems = app(Client::class)->collections[config('scout.prefix').'agenda_items'];
    expect(fn () => $agendaItems->retrieve())->toThrow(ObjectNotFound::class);
});
