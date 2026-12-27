<?php

use App\Models\Calendar;
use App\Models\ContentPart;
use App\Models\EventType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\News;
use App\Models\Page;
use App\Models\Tag;
use App\Models\Tenant;
use App\Services\ContentResolution\ContentPartResolver;
use App\Services\ContentResolution\ResolutionContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::factory()->create(['alias' => 'testfak']);
    $this->context = new ResolutionContext(tenant: $this->tenant, locale: 'lt', subdomain: 'testfak');
    $this->resolver = app(ContentPartResolver::class);
});

function makeResolvablePart(string $type, array $jsonContent = [], ?array $options = null, ?int $id = null): ContentPart
{
    $part = new ContentPart([
        'type' => $type,
        'json_content' => $jsonContent,
        'options' => $options,
    ]);
    $part->id = $id ?? random_int(100000, 999999);

    return $part;
}

describe('ContentPartResolver::resolvableTypes', function (): void {
    test('lists exactly the dynamic types', function (): void {
        expect(ContentPartResolver::resolvableTypes())->toEqualCanonicalizing([
            'link-list', 'event-list', 'news', 'calendar', 'institution-list', 'form',
        ]);
    });
});

describe('ContentPartResolver::resolveAll', function (): void {
    test('ignores content parts of unresolvable types (e.g. person-quote, tiptap)', function (): void {
        $parts = collect([
            makeResolvablePart('tiptap', ['type' => 'doc'], null, 1),
        ]);

        expect($this->resolver->resolveAll($parts, $this->context))->toBe([]);
    });

    test('fetches pinned pages once for multiple link lists', function (): void {
        [$first, $second] = Page::factory()->count(2)->for($this->tenant)->create([
            'lang' => 'lt',
            'is_active' => true,
        ])->all();
        $parts = [
            makeResolvablePart('link-list', [], ['source' => 'pages', 'mode' => 'specific', 'pageIds' => [$first->id]], 1),
            makeResolvablePart('link-list', [], ['source' => 'pages', 'mode' => 'specific', 'pageIds' => [$second->id]], 2),
        ];

        DB::enableQueryLog();
        try {
            $resolved = $this->resolver->resolveAll($parts, $this->context);
            $pageQueries = collect(DB::getQueryLog())
                ->filter(fn (array $query) => str_contains($query['query'], 'from "pages"'));
        } finally {
            DB::disableQueryLog();
        }

        expect($pageQueries)->toHaveCount(1)
            ->and(array_column($resolved[1]['items'], 'id'))->toBe([$first->id])
            ->and(array_column($resolved[2]['items'], 'id'))->toBe([$second->id]);
    });
});

describe('ContentPartResolver::resolveOne', function (): void {
    test('returns null for a non-resolvable type', function (): void {
        expect($this->resolver->resolveOne('person-quote', [], null, $this->context))->toBeNull();
    });

    test('resolves an unsaved part through the same resolver public rendering uses', function (): void {
        $result = $this->resolver->resolveOne('link-list', ['links' => [
            ['title' => 'Example', 'url' => 'https://vusa.lt'],
        ]], ['source' => 'manual'], $this->context);

        expect($result['type'])->toBe('link-list')
            ->and($result['items'])->toHaveCount(1)
            ->and($result['items'][0]['title'])->toBe('Example');
    });
});

describe('LinkListResolver — manual links', function (): void {
    test('drops a link missing a title or an invalid url', function (): void {
        $part = makeResolvablePart('link-list', ['links' => [
            ['title' => 'Good', 'url' => 'https://vusa.lt'],
            ['title' => '', 'url' => 'https://vusa.lt'],
            ['title' => 'Bad scheme', 'url' => 'javascript:alert(1)'],
        ]], ['source' => 'manual']);

        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toHaveCount(1)
            ->and($resolved[$part->id]['items'][0]['title'])->toBe('Good');
    });

    test('passes through a manual link\'s imageUrl so the photo style has something to render', function (): void {
        $part = makeResolvablePart('link-list', ['links' => [
            ['title' => 'With image', 'url' => 'https://vusa.lt', 'imageUrl' => '/uploads/foto.png'],
            ['title' => 'Without image', 'url' => 'https://vusa.lt/no-image'],
        ]], ['source' => 'manual']);

        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);
        $items = collect($resolved[$part->id]['items']);

        expect($items->firstWhere('title', 'With image')['imageUrl'])->toBe('/uploads/foto.png')
            ->and($items->firstWhere('title', 'Without image')['imageUrl'])->toBeNull();
    });

    test('caps manual links at 12', function (): void {
        $links = collect(range(1, 15))->map(fn ($i) => ['title' => "Link $i", 'url' => "https://vusa.lt/$i"])->all();
        $part = makeResolvablePart('link-list', ['links' => $links], ['source' => 'manual']);

        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toHaveCount(12);
    });
});

describe('LinkListResolver — news source', function (): void {
    test('drops a pinned news id that is a draft', function (): void {
        $news = News::factory()->for($this->tenant)->create(['lang' => 'lt', 'draft' => true]);
        $part = makeResolvablePart('link-list', [], ['source' => 'news', 'mode' => 'specific', 'newsIds' => [$news->id]]);

        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toBeEmpty();
    });

    test('drops a pinned news id that is not yet published', function (): void {
        $news = News::factory()->for($this->tenant)->create(['lang' => 'lt', 'draft' => false, 'publish_time' => now()->addWeek()]);
        $part = makeResolvablePart('link-list', [], ['source' => 'news', 'mode' => 'specific', 'newsIds' => [$news->id]]);

        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toBeEmpty();
    });

    test('includes a live, published, pinned news item with a working href', function (): void {
        $news = News::factory()->for($this->tenant)->create([
            'lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDay(), 'title' => 'Naujiena',
        ]);
        $part = makeResolvablePart('link-list', [], ['source' => 'news', 'mode' => 'specific', 'newsIds' => [$news->id]]);

        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);
        $item = $resolved[$part->id]['items'][0];

        expect($item['id'])->toBe($news->id)
            ->and($item['title'])->toBe('Naujiena')
            ->and($item['href'])->toContain($news->permalink);
    });

    test('follows other_lang_id when the pinned news is in the wrong language, and drops it when there is no counterpart', function (): void {
        $enNews = News::factory()->for($this->tenant)->create(['lang' => 'en', 'draft' => false, 'publish_time' => now()->subDay()]);
        $part = makeResolvablePart('link-list', [], ['source' => 'news', 'mode' => 'specific', 'newsIds' => [$enNews->id]]);

        // Viewer is on the LT locale, the pinned article is EN with no counterpart.
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toBeEmpty()
            ->and($resolved[$part->id]['meta']['droppedForLocale'])->toBe(1);
    });

    test('checks the publication time again when a pinned article follows its translation', function (): void {
        $this->freezeTime();
        $publishTime = now()->addHour()->startOfSecond();
        $translation = News::factory()->for($this->tenant)->create(['lang' => 'lt', 'publish_time' => $publishTime]);
        $source = News::factory()->for($this->tenant)->create(['lang' => 'en', 'other_lang_id' => $translation->id]);
        $part = makeResolvablePart('link-list', [], ['source' => 'news', 'mode' => 'specific', 'newsIds' => [$source->id]]);

        expect($this->resolver->resolveAll(collect([$part]), $this->context)[$part->id]['items'])->toBeEmpty();

        $this->travelTo($publishTime);
        $items = $this->resolver->resolveAll(collect([$part]), $this->context)[$part->id]['items'];

        expect(array_column($items, 'id'))->toBe([$translation->id]);
    });

    test('latest mode filters by topic alias and the current tenant', function (): void {
        $topic = Tag::factory()->create(['alias' => 'announcements', 'is_topic' => true]);
        $anotherTopic = Tag::factory()->create(['alias' => 'not-announcements', 'is_topic' => true]);
        $matching = News::factory()->for($this->tenant)->create([
            'lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDay(),
        ]);
        $matching->tags()->attach($topic);
        $otherTopic = News::factory()->for($this->tenant)->create([
            'lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDay(),
        ]);
        $otherTopic->tags()->attach($anotherTopic);
        $otherTenant = Tenant::factory()->create();
        $otherTenantNews = News::factory()->for($otherTenant)->create([
            'lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDay(),
        ]);
        $otherTenantNews->tags()->attach($topic);

        $part = makeResolvablePart('link-list', [], ['source' => 'news', 'mode' => 'latest', 'topicAlias' => 'announcements', 'tenantScope' => 'current']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $ids = collect($resolved[$part->id]['items'])->pluck('id')->all();
        expect($ids)->toBe([$matching->id])
            ->and($ids)->not->toContain($otherTopic->id);
    });

    test('latest mode with tenantScope "all" includes news from every tenant', function (): void {
        $otherTenant = Tenant::factory()->create();
        $ownNews = News::factory()->for($this->tenant)->create(['lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDay()]);
        $otherNews = News::factory()->for($otherTenant)->create(['lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDay()]);

        $part = makeResolvablePart('link-list', [], ['source' => 'news', 'mode' => 'latest', 'tenantScope' => 'all']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $ids = collect($resolved[$part->id]['items'])->pluck('id')->all();
        expect($ids)->toContain($ownNews->id)
            ->and($ids)->toContain($otherNews->id);
    });

    test('clamps limit to the 1-12 range', function (): void {
        // 13, not 12: with exactly 12 available, "12 results" would hold even if the
        // clamp did nothing — one extra record is needed to actually prove truncation.
        News::factory()->for($this->tenant)->count(13)->create(['lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDay()]);
        $part = makeResolvablePart('link-list', [], ['source' => 'news', 'mode' => 'latest', 'limit' => 99]);

        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toHaveCount(12);
    });
});

describe('LinkListResolver — pages source', function (): void {
    test('drops an inactive pinned page', function (): void {
        $page = Page::factory()->for($this->tenant)->create(['lang' => 'lt', 'is_active' => false]);
        $part = makeResolvablePart('link-list', [], ['source' => 'pages', 'mode' => 'specific', 'pageIds' => [$page->id]]);

        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toBeEmpty();
    });

    test('includes a live pinned page', function (): void {
        $page = Page::factory()->for($this->tenant)->create(['lang' => 'lt', 'is_active' => true, 'title' => 'Puslapis']);
        $part = makeResolvablePart('link-list', [], ['source' => 'pages', 'mode' => 'specific', 'pageIds' => [$page->id]]);

        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'][0]['title'])->toBe('Puslapis');
    });
});

describe('EventListResolver', function (): void {
    test('year mode filters to the given year only', function (): void {
        $inYear = Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'date' => Carbon::create(2025, 6, 1)]);
        Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'date' => Carbon::create(2024, 6, 1)]);

        $part = makeResolvablePart('event-list', [], ['mode' => 'year', 'year' => 2025, 'tenantScope' => 'current']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $ids = collect($resolved[$part->id]['items'])->pluck('id')->all();
        expect($ids)->toBe([$inYear->id]);
    });

    test('excludes draft events', function (): void {
        Calendar::factory()->for($this->tenant)->create(['is_draft' => true, 'date' => now()]);
        $part = makeResolvablePart('event-list', [], ['mode' => 'upcoming', 'tenantScope' => 'current']);

        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toBeEmpty();
    });

    test('a trashed event type still works as a grouping key', function (): void {
        // 'stovykla' is a globally seeded slug (seed_event_types) — reuse it rather
        // than colliding on the unique constraint.
        $eventType = EventType::query()->where('slug', 'stovykla')->firstOrFail();
        $event = Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'event_type_id' => $eventType->id, 'date' => now()]);
        $eventType->delete();

        $part = makeResolvablePart('event-list', [], ['mode' => 'upcoming', 'eventTypeSlug' => 'stovykla', 'tenantScope' => 'current']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect(collect($resolved[$part->id]['items'])->pluck('id')->all())->toBe([$event->id]);
    });

    test('groupBy tenant with the "full" label style prefixes the locative fullname', function (): void {
        $tenantB = Tenant::factory()->create(['fullname' => 'Kito fakulteto atstovybė']);
        Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'date' => now()]);
        Calendar::factory()->for($tenantB)->create(['is_draft' => false, 'date' => now()]);

        $part = makeResolvablePart('event-list', [], ['mode' => 'upcoming', 'groupBy' => 'tenant', 'tenantScope' => 'all', 'tenantLabelPrefix' => 'VU', 'tenantLabelStyle' => 'full']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['groups'])->toHaveCount(2);
        $labels = collect($resolved[$part->id]['groups'])->pluck('label')->all();
        expect($labels)->toContain('VU Kito fakulteto atstovybė');
    });

    test('groupBy tenant with the "faculty" label style renders "VU <nominative faculty>" derived from the locative fullname', function (): void {
        // Port of getFacultyName (Utils/String.ts): "...Filologijos fakultete" → "VU Filologijos fakultetas".
        $tenantB = Tenant::factory()->create(['fullname' => 'Vilniaus universiteto Studentų atstovybė Filologijos fakultete', 'shortname_vu' => 'VU FlF']);
        Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'date' => now()]);
        Calendar::factory()->for($tenantB)->create(['is_draft' => false, 'date' => now()]);

        $part = makeResolvablePart('event-list', [], ['mode' => 'upcoming', 'groupBy' => 'tenant', 'tenantScope' => 'all', 'tenantLabelStyle' => 'faculty']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $labels = collect($resolved[$part->id]['groups'])->pluck('label')->all();
        expect($labels)->toContain('VU Filologijos fakultetas')
            ->and($labels)->not->toContain('VU FlF')
            ->and($labels)->not->toContain('Vilniaus universiteto Studentų atstovybė Filologijos fakultete');
    });

    test('the "faculty" label style falls back to the fullname for the central tenant (no faculty part)', function (): void {
        $central = Tenant::factory()->create(['fullname' => 'Vilniaus universiteto Studentų atstovybė']);
        Calendar::factory()->for($central)->create(['is_draft' => false, 'date' => now()]);

        $part = makeResolvablePart('event-list', [], ['mode' => 'upcoming', 'groupBy' => 'tenant', 'tenantScope' => 'all', 'tenantLabelStyle' => 'faculty']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $labels = collect($resolved[$part->id]['groups'])->pluck('label')->all();
        expect($labels)->toContain('Vilniaus universiteto Studentų atstovybė');
    });

    test('groups are sorted alphabetically by label, not by which tenant has the earliest event', function (): void {
        // Tenant Z has the earliest event, but its label ("VU Z...") should still sort last.
        // Fullnames end in a non-locative suffix so faculty derivation leaves them unchanged.
        $tenantZ = Tenant::factory()->create(['fullname' => 'Vilniaus universiteto Studentų atstovybė Z padalinys']);
        $tenantA = Tenant::factory()->create(['fullname' => 'Vilniaus universiteto Studentų atstovybė A padalinys']);
        Calendar::factory()->for($tenantZ)->create(['is_draft' => false, 'date' => now()]);
        Calendar::factory()->for($tenantA)->create(['is_draft' => false, 'date' => now()->addDay()]);

        $part = makeResolvablePart('event-list', [], ['mode' => 'upcoming', 'groupBy' => 'tenant', 'tenantScope' => 'all', 'tenantLabelStyle' => 'faculty']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $labels = collect($resolved[$part->id]['groups'])->pluck('label')->all();
        expect($labels)->toBe(['VU A padalinys', 'VU Z padalinys']);
    });

    test('en locale only returns international events', function (): void {
        $intl = Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'is_international' => true, 'date' => now()]);
        Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'is_international' => false, 'date' => now()]);

        $enContext = new ResolutionContext(tenant: $this->tenant, locale: 'en', subdomain: 'testfak');
        $part = makeResolvablePart('event-list', [], ['mode' => 'upcoming', 'tenantScope' => 'current']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $enContext);

        expect(collect($resolved[$part->id]['items'])->pluck('id')->all())->toBe([$intl->id]);
    });

    test('imageUrl falls back to the main_image collection when no gallery images exist', function (): void {
        Storage::fake('spatieMediaLibrary');
        $event = Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'date' => now()]);
        $event->addMedia(UploadedFile::fake()->image('main.jpg'))->toMediaCollection('main_image');

        $part = makeResolvablePart('event-list', [], ['mode' => 'upcoming', 'tenantScope' => 'current']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'][0]['imageUrl'])->not->toBeNull();
    });

    test('clamps the date range mode to MAX_RANGE_DAYS', function (): void {
        $start = Carbon::parse('2015-01-01');
        Calendar::factory()->for($this->tenant)->create([
            'title' => 'Inside range', 'is_draft' => false,
            'date' => $start->copy()->addDays(Calendar::MAX_RANGE_DAYS - 1),
        ]);
        Calendar::factory()->for($this->tenant)->create([
            'title' => 'Beyond range', 'is_draft' => false,
            'date' => $start->copy()->addDays(Calendar::MAX_RANGE_DAYS + 1),
        ]);
        $part = makeResolvablePart('event-list', [], [
            'mode' => 'range',
            'dateFrom' => '2015-01-01',
            'dateTo' => '2025-01-01',
            'tenantScope' => 'current',
        ]);

        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect(array_column($resolved[$part->id]['items'], 'title'))->toBe(['Inside range']);
    });
});

describe('NewsBlockResolver / CalendarBlockResolver bridges', function (): void {
    test('news bridge returns the same shape as NewsCollection::getPublishedForTenant', function (): void {
        News::factory()->for($this->tenant)->create(['lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDay(), 'title' => 'Bridge test']);
        $part = makeResolvablePart('news', ['title' => '']);

        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['type'])->toBe('news')
            ->and($resolved[$part->id]['items'][0])->toHaveKeys(['id', 'title', 'lang', 'short', 'publish_time', 'permalink', 'image']);
    });

    test('news bridge filters by topic, tag, selected tenants and limit', function (): void {
        $otherTenant = Tenant::factory()->create();
        $topic = Tag::factory()->create(['alias' => 'announcements', 'is_topic' => true]);
        $tag = Tag::factory()->create(['alias' => 'important']);
        $matching = News::factory()->for($otherTenant)->create([
            'lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDay(),
        ]);
        $matching->tags()->attach([$topic->id, $tag->id]);

        $wrongTag = News::factory()->for($otherTenant)->create([
            'lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDays(2),
        ]);
        $wrongTag->tags()->attach($topic);
        $wrongTenant = News::factory()->for($this->tenant)->create([
            'lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDays(3),
        ]);
        $wrongTenant->tags()->attach([$topic->id, $tag->id]);

        $part = makeResolvablePart('news', ['title' => ''], [
            'topicAlias' => 'announcements',
            'tagAlias' => 'important',
            'tenantScope' => [$otherTenant->id],
            'limit' => 1,
        ]);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toHaveCount(1)
            ->and($resolved[$part->id]['items'][0]['id'])->toBe($matching->id)
            ->and($resolved[$part->id]['items'][0]['id'])->not->toBe($wrongTag->id);
    });

    test('news bridge keeps legacy blocks scoped to the current tenant', function (): void {
        $own = News::factory()->for($this->tenant)->create([
            'lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDay(),
        ]);
        $other = News::factory()->for(Tenant::factory())->create([
            'lang' => 'lt', 'draft' => false, 'publish_time' => now()->subDay(),
        ]);

        $part = makeResolvablePart('news', ['title' => '']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect(collect($resolved[$part->id]['items'])->pluck('id')->all())
            ->toContain($own->id)
            ->not->toContain($other->id);
    });

    test('calendar bridge excludes drafts and defaults to every tenant (tenantScope unset)', function (): void {
        $otherTenant = Tenant::factory()->create();
        $event = Calendar::factory()->for($otherTenant)->create(['is_draft' => false, 'date' => now()]);
        Calendar::factory()->for($this->tenant)->create(['is_draft' => true, 'date' => now()]);

        $part = makeResolvablePart('calendar', ['title' => '']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $ids = collect($resolved[$part->id]['items'])->pluck('id')->all();
        expect($ids)->toContain($event->id)
            ->and($resolved[$part->id]['items'][0])->toHaveKeys(['title', 'date', 'location', 'event_type', 'public_url'])
            ->not->toHaveKeys(['meeting_id', 'registration_form_id', 'media', 'is_draft']);
    });

    test('calendar bridge tenantScope "current" restricts to the viewing tenant', function (): void {
        $otherTenant = Tenant::factory()->create();
        $own = Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'date' => now()]);
        $other = Calendar::factory()->for($otherTenant)->create(['is_draft' => false, 'date' => now()]);

        $part = makeResolvablePart('calendar', ['title' => ''], ['tenantScope' => 'current']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $ids = collect($resolved[$part->id]['items'])->pluck('id')->all();
        expect($ids)->toBe([$own->id])
            ->and($ids)->not->toContain($other->id);
    });

    test('calendar bridge tenantScope as an array restricts to exactly those tenants', function (): void {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $tenantC = Tenant::factory()->create();
        $eventA = Calendar::factory()->for($tenantA)->create(['is_draft' => false, 'date' => now()]);
        $eventB = Calendar::factory()->for($tenantB)->create(['is_draft' => false, 'date' => now()]);
        Calendar::factory()->for($tenantC)->create(['is_draft' => false, 'date' => now()]);

        $part = makeResolvablePart('calendar', ['title' => ''], ['tenantScope' => [$tenantA->id, $tenantB->id]]);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $ids = collect($resolved[$part->id]['items'])->pluck('id')->all();
        expect($ids)->toEqualCanonicalizing([$eventA->id, $eventB->id]);
    });

    test('calendar bridge tenantScope as an empty array ("None" selected) returns zero events, not every tenant\'s', function (): void {
        Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'date' => now()]);

        $part = makeResolvablePart('calendar', ['title' => ''], ['tenantScope' => []]);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toBeEmpty();
    });

    test('calendar bridge returns the soonest upcoming events first, excluding past ones', function (): void {
        $past = Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'date' => now()->subWeek()]);
        $soonest = Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'date' => now()->addDays(2)]);
        $furthest = Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'date' => now()->addDays(10)]);

        // With a small limit, `orderByDesc('date')` (the old query) would return
        // $furthest instead of $soonest, and would never exclude $past at all.
        $part = makeResolvablePart('calendar', ['title' => ''], ['limit' => 2]);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $ids = collect($resolved[$part->id]['items'])->pluck('id')->all();
        expect($ids)->toBe([$soonest->id, $furthest->id])
            ->and($ids)->not->toContain($past->id);
    });

    test('calendar bridge respects options.limit', function (): void {
        Calendar::factory()->for($this->tenant)->count(5)->create(['is_draft' => false, 'date' => now()]);

        $part = makeResolvablePart('calendar', ['title' => ''], ['limit' => 2]);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toHaveCount(2)
            ->and($resolved[$part->id]['meta']['total'])->toBe(2);
    });

    test('calendar bridge clamps limit to the 1-10 range', function (): void {
        // 11, not 10: with exactly 10 available, "10 results" would hold even if the
        // clamp did nothing — one extra record is needed to actually prove truncation.
        Calendar::factory()->for($this->tenant)->count(11)->create(['is_draft' => false, 'date' => now()]);

        $part = makeResolvablePart('calendar', ['title' => ''], ['limit' => 500]);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toHaveCount(10);
    });

    test('calendar bridge filters by eventTypeSlug, keeping a trashed event type working as a grouping key', function (): void {
        $eventType = EventType::factory()->create(['slug' => 'concerts']);
        $eventType->delete();
        $otherEventType = EventType::factory()->create(['slug' => 'workshops']);

        $matching = Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'date' => now(), 'event_type_id' => $eventType->id]);
        $other = Calendar::factory()->for($this->tenant)->create(['is_draft' => false, 'date' => now(), 'event_type_id' => $otherEventType->id]);

        $part = makeResolvablePart('calendar', ['title' => ''], ['eventTypeSlug' => 'concerts']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $ids = collect($resolved[$part->id]['items'])->pluck('id')->all();
        expect($ids)->toContain($matching->id)
            ->and($ids)->not->toContain($other->id);
    });
});

describe('InstitutionListResolver', function (): void {
    test('filters institutions by typeSlug', function (): void {
        $pkpType = InstitutionType::factory()->create(['slug' => 'pkp', 'title' => ['lt' => 'PKP', 'en' => 'PKP']]);
        $otherType = InstitutionType::factory()->create(['slug' => 'other', 'title' => ['lt' => 'Other', 'en' => 'Other']]);

        $pkpInstitution = Institution::factory()->for($this->tenant)->create(['is_active' => true, 'name' => ['lt' => 'PKP Club', 'en' => 'PKP Club']]);
        $pkpInstitution->types()->attach($pkpType);

        $otherInstitution = Institution::factory()->for($this->tenant)->create(['is_active' => true, 'name' => ['lt' => 'Other Org', 'en' => 'Other Org']]);
        $otherInstitution->types()->attach($otherType);

        $part = makeResolvablePart('institution-list', ['title' => ''], ['typeSlug' => 'pkp']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $ids = collect($resolved[$part->id]['items'])->pluck('id')->all();
        expect($ids)->toContain($pkpInstitution->id)
            ->and($ids)->not->toContain($otherInstitution->id)
            ->and($resolved[$part->id]['meta']['total'])->toBe(1);
    });

    test('filters institutions by tenantScope current vs all', function (): void {
        $otherTenant = Tenant::factory()->create(['alias' => 'othertenant']);
        $type = InstitutionType::factory()->create(['slug' => 'pkp', 'title' => ['lt' => 'PKP', 'en' => 'PKP']]);

        $currentInst = Institution::factory()->for($this->tenant)->create(['is_active' => true, 'name' => ['lt' => 'Current Inst', 'en' => 'Current Inst']]);
        $currentInst->types()->attach($type);

        $otherInst = Institution::factory()->for($otherTenant)->create(['is_active' => true, 'name' => ['lt' => 'Other Inst', 'en' => 'Other Inst']]);
        $otherInst->types()->attach($type);

        // tenantScope: current
        $currentPart = makeResolvablePart('institution-list', ['title' => ''], ['typeSlug' => 'pkp', 'tenantScope' => 'current']);
        $currentResolved = $this->resolver->resolveAll(collect([$currentPart->id => $currentPart]), $this->context);
        $currentIds = collect($currentResolved[$currentPart->id]['items'])->pluck('id')->all();
        expect($currentIds)->toContain($currentInst->id)
            ->and($currentIds)->not->toContain($otherInst->id);

        // tenantScope: all
        $allPart = makeResolvablePart('institution-list', ['title' => ''], ['typeSlug' => 'pkp', 'tenantScope' => 'all']);
        $allResolved = $this->resolver->resolveAll(collect([$allPart->id => $allPart]), $this->context);
        $allIds = collect($allResolved[$allPart->id]['items'])->pluck('id')->all();
        expect($allIds)->toContain($currentInst->id)
            ->and($allIds)->toContain($otherInst->id);
    });

    test('excludes inactive institutions', function (): void {
        $type = InstitutionType::factory()->create(['slug' => 'pkp', 'title' => ['lt' => 'PKP', 'en' => 'PKP']]);

        $active = Institution::factory()->for($this->tenant)->create(['is_active' => true, 'name' => ['lt' => 'Active', 'en' => 'Active']]);
        $active->types()->attach($type);

        $inactive = Institution::factory()->for($this->tenant)->create(['is_active' => false, 'name' => ['lt' => 'Inactive', 'en' => 'Inactive']]);
        $inactive->types()->attach($type);

        $part = makeResolvablePart('institution-list', ['title' => ''], ['typeSlug' => 'pkp']);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        $ids = collect($resolved[$part->id]['items'])->pluck('id')->all();
        expect($ids)->toContain($active->id)
            ->and($ids)->not->toContain($inactive->id);
    });

    test('clamps limit to maximum and respects limit option', function (): void {
        $type = InstitutionType::factory()->create(['slug' => 'pkp', 'title' => ['lt' => 'PKP', 'en' => 'PKP']]);

        for ($i = 0; $i < 5; $i++) {
            $inst = Institution::factory()->for($this->tenant)->create(['is_active' => true, 'name' => ['lt' => "Inst {$i}", 'en' => "Inst {$i}"]]);
            $inst->types()->attach($type);
        }

        $part = makeResolvablePart('institution-list', ['title' => ''], ['typeSlug' => 'pkp', 'limit' => 2]);
        $resolved = $this->resolver->resolveAll(collect([$part->id => $part]), $this->context);

        expect($resolved[$part->id]['items'])->toHaveCount(2)
            ->and($resolved[$part->id]['meta']['total'])->toBe(2);
    });
});
