<?php

use App\Enums\TenantType;
use App\Helpers\ShortUrlHelper;
use App\Models\Calendar;
use App\Models\Document;
use App\Models\Institution;
use App\Models\Navigation;
use App\Models\News;
use App\Models\Page;
use App\Models\QuickLink;
use App\Models\Tag;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::FULL_ADMIN, $this->tenant);
});

describe('resolve-url endpoint', function (): void {
    test('resolves a page URL', function (): void {
        $page = Page::factory()->for($this->tenant)->create(['lang' => 'lt', 'permalink' => 'apie-mus']);

        $response = asUser($this->admin)
            ->postJson(route('api.v1.admin.navigation.resolveUrl'), [
                'collection' => 'pages',
                'id' => $page->id,
            ]);

        $response->assertOk()->assertJsonPath('success', true);
        expect($response->json('data.url'))->toContain('apie-mus');
    });

    test('resolves a news URL', function (): void {
        $news = News::factory()->for($this->tenant)->create(['lang' => 'lt', 'permalink' => 'nauja-naujiena']);

        $response = asUser($this->admin)
            ->postJson(route('api.v1.admin.navigation.resolveUrl'), [
                'collection' => 'news',
                'id' => $news->id,
            ]);

        $response->assertOk();
        expect($response->json('data.url'))->toContain('nauja-naujiena');
    });

    test('resolves a calendar event to its permalink URL', function (): void {
        $calendar = Calendar::factory()->for($this->tenant)->create([
            'date' => '2026-11-05 18:00:00',
            'permalink' => ['lt' => 'rudens-renginys', 'en' => 'autumn-event'],
        ]);

        $response = asUser($this->admin)
            ->postJson(route('api.v1.admin.navigation.resolveUrl'), [
                'collection' => 'calendar',
                'id' => $calendar->id,
            ]);

        $response->assertOk();
        expect($response->json('data.url'))->toEndWith('/2026/rudens-renginys');
    });

    test('resolves an institution URL', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create();

        $response = asUser($this->admin)
            ->postJson(route('api.v1.admin.navigation.resolveUrl'), [
                'collection' => 'institutions',
                'id' => $institution->id,
            ]);

        $response->assertOk();
        expect($response->json('data.url'))->toContain((string) $institution->id);
    });

    test('resolves a document URL from its anonymous_url', function (): void {
        $document = Document::factory()->create(['anonymous_url' => 'https://vusa.lt/files/doc.pdf']);

        $response = asUser($this->admin)
            ->postJson(route('api.v1.admin.navigation.resolveUrl'), [
                'collection' => 'documents',
                'id' => $document->id,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.url', 'https://vusa.lt/files/doc.pdf');
    });

    test('resolves a topic URL against www regardless of the current tenant', function (): void {
        $tag = Tag::factory()->create(['alias' => 'renginiai', 'is_topic' => true]);

        $response = asUser($this->admin)
            ->postJson(route('api.v1.admin.navigation.resolveUrl'), [
                'collection' => 'topics',
                'id' => $tag->id,
            ]);

        $response->assertOk();
        expect($response->json('data.url'))
            ->toContain('renginiai')
            ->toContain('www');
    });

    test('returns 404 for a record that does not exist', function (): void {
        asUser($this->admin)
            ->postJson(route('api.v1.admin.navigation.resolveUrl'), [
                'collection' => 'pages',
                'id' => 999999,
            ])
            ->assertNotFound();
    });

    test('rejects an unknown collection', function (): void {
        asUser($this->admin)
            ->postJson(route('api.v1.admin.navigation.resolveUrl'), [
                'collection' => 'meetings',
                'id' => 1,
            ])
            ->assertUnprocessable();
    });

    test('unauthenticated user cannot resolve a URL', function (): void {
        $page = Page::factory()->for($this->tenant)->create();

        $this->postJson(route('api.v1.admin.navigation.resolveUrl'), [
            'collection' => 'pages',
            'id' => $page->id,
        ])->assertUnauthorized();
    });
});

describe('describe-url endpoint', function (): void {
    test('finds a page on the requested tenant across hosts and URL encodings', function (): void {
        $main = Tenant::main();
        $unit = Tenant::query()->where('alias', 'mif')->firstOrFail();
        $permalink = 'mūsų-veikla';
        Page::factory()->active()->for($main)->create(['permalink' => $permalink, 'lang' => 'lt', 'title' => 'Main page']);
        $page = Page::factory()->active()->for($unit)->create(['permalink' => $permalink, 'lang' => 'lt', 'title' => 'Unit page']);

        foreach ([
            $page->publicUrl() => 'Unit page',
            'https://mif.vusa.lt/lt/'.rawurlencode($permalink).'/?test=1#about' => 'Unit page',
            '/lt/'.$permalink => 'Main page',
            'lt/'.$permalink => 'Main page',
            '/'.$permalink => 'Main page',
        ] as $url => $title) {
            asUser($this->admin)->postJson(route('api.v1.admin.navigation.describeUrl'), ['url' => $url])
                ->assertOk()->assertExactJson([
                    'success' => true,
                    'data' => ['kind' => 'record', 'type' => 'pages', 'title' => $title, 'host' => null, 'state' => 'published'],
                ]);
        }
    });

    test('finds news and its retired permalink', function (): void {
        $article = News::factory()->for($this->tenant)->create([
            'lang' => 'lt', 'permalink' => 'ankstesnis', 'title' => 'Naujienos pavadinimas',
            'draft' => false, 'publish_time' => now()->subDay(),
        ]);
        $retired = $article->publicUrl();
        $article->update(['permalink' => 'dabartinis']);

        foreach ([$article->publicUrl(), $retired.'?from=menu#story'] as $url) {
            asUser($this->admin)->postJson(route('api.v1.admin.navigation.describeUrl'), ['url' => $url])
                ->assertOk()->assertJsonPath('data', [
                    'kind' => 'record', 'type' => 'news', 'title' => 'Naujienos pavadinimas', 'host' => null, 'state' => 'published',
                ]);
        }
    });

    test('finds calendar events by permalink and legacy id', function (): void {
        $event = Calendar::factory()->for($this->tenant)->create([
            'date' => '2026-11-05 18:00:00',
            'is_draft' => false,
            'permalink' => ['lt' => 'rudens-renginys', 'en' => 'autumn-event'],
            'title' => ['lt' => 'Rudens renginys', 'en' => 'Autumn event'],
        ]);

        foreach ([$event->publicUrl('en'), '/en/kalendorius/renginys/'.$event->id, '/en/kalendorius/2026/11/05/autumn-event'] as $url) {
            asUser($this->admin)->postJson(route('api.v1.admin.navigation.describeUrl'), ['url' => $url])
                ->assertOk()->assertJsonPath('data', [
                    'kind' => 'record', 'type' => 'calendar', 'title' => 'Autumn event', 'host' => null, 'state' => 'published',
                ]);
        }
    });

    test('finds PKP institutions on www by alias and id even with the other language slug', function (): void {
        $pkp = Tenant::factory()->create(['type' => TenantType::Pkp]);
        $institution = Institution::factory()->for($pkp)->create([
            'alias' => 'taryba',
            'name' => ['lt' => 'Taryba', 'en' => 'Council'],
            'is_active' => true,
        ]);

        foreach ([$institution->publicUrl('en'), '/en/kontaktai/taryba', '/en/contacts/id/'.$institution->id] as $url) {
            asUser($this->admin)->postJson(route('api.v1.admin.navigation.describeUrl'), ['url' => $url])
                ->assertOk()->assertJsonPath('data', [
                    'kind' => 'record', 'type' => 'institutions', 'title' => 'Council', 'host' => null, 'state' => 'published',
                ]);
        }
    });

    test('finds documents by anonymous URL and short link', function (): void {
        $document = Document::factory()->create(['anonymous_url' => 'https://example.sharepoint.com/link?token=abc', 'title' => 'Public document']);

        foreach ([$document->anonymous_url, '/d/'.ShortUrlHelper::encode($document->id)] as $url) {
            asUser($this->admin)->postJson(route('api.v1.admin.navigation.describeUrl'), ['url' => $url])
                ->assertOk()->assertJsonPath('data', [
                    'kind' => 'record', 'type' => 'documents', 'title' => 'Public document', 'host' => null, 'state' => 'published',
                ]);
        }
    });

    test('finds a topic with the name in the URL language', function (): void {
        Tag::factory()->topic()->create(['alias' => 'renginiai', 'name' => ['lt' => 'Renginiai', 'en' => 'Events']]);

        asUser($this->admin)->postJson(route('api.v1.admin.navigation.describeUrl'), ['url' => '/en/topic/renginiai'])
            ->assertOk()->assertJsonPath('data', [
                'kind' => 'record', 'type' => 'topics', 'title' => 'Events', 'host' => null, 'state' => 'published',
            ]);
    });

    test('describes an unpublished record without leaking its title', function (): void {
        $article = News::factory()->for($this->tenant)->create([
            'draft' => true, 'lang' => 'lt', 'permalink' => 'private-news', 'title' => 'Unreleased announcement',
        ]);

        asUser($this->admin)->postJson(route('api.v1.admin.navigation.describeUrl'), ['url' => $article->publicUrl()])
            ->assertOk()
            ->assertJsonPath('data', ['kind' => 'record', 'type' => 'news', 'title' => null, 'host' => null, 'state' => 'unpublished'])
            ->assertDontSee('Unreleased announcement');
    });

    test('describes missing record addresses', function (string $url, string $type): void {
        asUser($this->admin)->postJson(route('api.v1.admin.navigation.describeUrl'), ['url' => $url])
            ->assertOk()->assertJsonPath('data', [
                'kind' => 'record', 'type' => $type, 'title' => null, 'host' => null, 'state' => 'missing',
            ]);
    })->with([
        ['/lt/naujiena/missing-news-998', 'news'],
        ['/lt/kalendorius/2026/missing-event-998', 'calendar'],
        ['/lt/tema/missing-topic-998', 'topics'],
        ['/lt/missing-page-998', 'pages'],
    ]);

    test('describes soft-deleted records as missing', function (): void {
        $page = Page::factory()->active()->for($this->tenant)->create(['title' => 'Deleted page', 'lang' => 'lt']);
        $url = $page->publicUrl();
        $page->delete();

        asUser($this->admin)->postJson(route('api.v1.admin.navigation.describeUrl'), ['url' => $url])
            ->assertOk()->assertJsonPath('data', [
                'kind' => 'record', 'type' => 'pages', 'title' => null, 'host' => null, 'state' => 'missing',
            ])->assertDontSee('Deleted page');
    });

    test('describes addresses without records', function (string $url, string $kind, ?string $host): void {
        asUser($this->admin)->postJson(route('api.v1.admin.navigation.describeUrl'), ['url' => $url])
            ->assertOk()->assertJsonPath('data', [
                'kind' => $kind, 'type' => null, 'title' => null, 'host' => $host, 'state' => null,
            ]);
    })->with([
        ['/', 'internal', null],
        ['/lt/naujienos/', 'internal', null],
        ['/lt/dokumentai?category=1', 'internal', null],
        ['/lt/kontaktai/koordinatoriai', 'internal', null],
        ['/lt/kontaktai/studentu-atstovai', 'internal', null],
        ['/lt/kontaktai/kategorija/komitetai', 'internal', null],
        ['/uploads/files/menu.pdf', 'internal', null],
        ['https://www.vu.lt/lt/naujienos', 'external', 'www.vu.lt'],
        ['https://tf.vu.lt/lt', 'external', 'tf.vu.lt'],
        ['https://evilvusa.lt/lt/naujienos', 'external', 'evilvusa.lt'],
        ['mailto:info@example.org', 'external', null],
        ['tel:+37012345678', 'external', null],
        ['https://example.org:99999', 'external', null],
        ['https://', 'external', null],
        ['/lt/%FF', 'external', null],
        ['#', 'none', null],
    ]);

    test('requires a URL string of at most 500 characters', function (array $payload): void {
        asUser($this->admin)->postJson(route('api.v1.admin.navigation.describeUrl'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('url');
    })->with([
        'missing' => [[]],
        'null' => [['url' => null]],
        'blank' => [['url' => '  ']],
        'array' => [['url' => ['https://example.org']]],
        'too long' => [['url' => str_repeat('a', 501)]],
    ]);
});

test('both lookup endpoints allow a quick-link-only tenant editor and deny an unrelated user', function (): void {
    $editor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $unrelated = makeUser($this->tenant);
    $page = Page::factory()->active()->for($this->tenant)->create(['lang' => 'lt']);
    $resolve = route('api.v1.admin.navigation.resolveUrl');
    $describe = route('api.v1.admin.navigation.describeUrl');

    expect($editor->can('viewAny', QuickLink::class))->toBeTrue()
        ->and($editor->can('viewAny', Navigation::class))->toBeFalse();

    asUser($editor)->postJson($resolve, ['collection' => 'pages', 'id' => $page->id])->assertOk();
    asUser($editor)->postJson($describe, ['url' => $page->publicUrl()])->assertOk();
    asUser($unrelated)->postJson($resolve, ['collection' => 'pages', 'id' => $page->id])->assertForbidden();
    asUser($unrelated)->postJson($describe, ['url' => $page->publicUrl()])->assertForbidden();
});

test('a quick link editor gets no address of a draft in another unit', function (): void {
    $editor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, Tenant::query()->whereKeyNot(Tenant::main()->id)->first());
    $draft = Page::factory()->for(Tenant::main())->create(['is_active' => false]);
    $public = Page::factory()->for(Tenant::main())->create(['is_active' => true]);
    $resolve = fn (Page $page) => asUser($editor)
        ->postJson(route('api.v1.admin.navigation.resolveUrl'), ['collection' => 'pages', 'id' => $page->id]);

    $resolve($draft)->assertNotFound();
    $resolve($public)->assertOk();
});
