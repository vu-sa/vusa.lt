<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Navigation;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use App\Services\ContentResolution\ContentPartResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->mainTenant = Tenant::main();
    $this->unitTenant = Tenant::query()->where('alias', '!=', 'vusa')->firstOrFail();
});

test('the public cache is flushed only once the page is committed', function (): void {
    $page = Page::factory()->for($this->mainTenant)->create(['lang' => 'lt']);
    $cached = fn () => Cache::tags([ContentPartResolver::CACHE_TAG]);
    $cached()->put('probe', 'old');

    DB::transaction(function () use ($page, $cached): void {
        $page->update(['title' => 'Naujas pavadinimas']);
        expect($cached()->get('probe'))->toBe('old');
    });

    expect($cached()->get('probe'))->toBeNull();
});

describe('page publicTranslation and cache invalidation (F-23)', function (): void {
    test('inactive counterpart is hidden from language switcher and hreflang', function (): void {
        $lt = Page::factory()->for($this->mainTenant)->create([
            'title' => 'Apie atstovybę',
            'permalink' => 'apie-atstovybe',
            'lang' => 'lt',
            'is_active' => true,
        ]);

        $en = Page::factory()->for($this->mainTenant)->create([
            'title' => 'About representation',
            'permalink' => 'about-representation',
            'lang' => 'en',
            'is_active' => false,
            'other_lang_id' => $lt->id,
        ]);
        $lt->update(['other_lang_id' => $en->id]);

        $response = $this->get($lt->publicUrl());
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('otherLangURL', null));
        expect($response->getContent())->not->toContain('about-representation');
    });

    test('active counterpart appears in language switcher and hreflang', function (): void {
        $lt = Page::factory()->for($this->mainTenant)->create([
            'title' => 'Apie atstovybę',
            'permalink' => 'apie-atstovybe-active',
            'lang' => 'lt',
            'is_active' => true,
        ]);

        $en = Page::factory()->for($this->mainTenant)->create([
            'title' => 'About representation',
            'permalink' => 'about-representation-active',
            'lang' => 'en',
            'is_active' => true,
            'other_lang_id' => $lt->id,
        ]);
        $lt->update(['other_lang_id' => $en->id]);

        $response = $this->get($lt->publicUrl());
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('otherLangURL', $en->publicUrl()));
        expect($response->getContent())->toContain('hreflang="en"');
    });

    test('page cache invalidates when the counterpart is activated and deactivated', function (): void {
        $lt = Page::factory()->for($this->mainTenant)->create([
            'title' => 'Apie atstovybę',
            'permalink' => 'apie-atstovybe-cache',
            'lang' => 'lt',
            'is_active' => true,
        ]);

        $en = Page::factory()->for($this->mainTenant)->create([
            'title' => 'About representation',
            'permalink' => 'about-representation-cache',
            'lang' => 'en',
            'is_active' => false,
            'other_lang_id' => $lt->id,
        ]);
        $lt->update(['other_lang_id' => $en->id]);

        $this->get($lt->publicUrl())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('otherLangURL', null));

        $en->update(['is_active' => true]);

        $this->get($lt->publicUrl())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('otherLangURL', $en->publicUrl()));

        $en->update(['is_active' => false]);

        $this->get($lt->publicUrl())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('otherLangURL', null));
    });
});

describe('wrong-locale canonical 301 redirects (R5-04)', function (): void {
    test('news requested under the wrong language prefix 301 redirects to publicUrl preserving query minus lang', function (): void {
        $news = News::factory()->for($this->mainTenant)->create([
            'permalink' => 'lietuviu-naujiena',
            'lang' => 'lt',
            'draft' => false,
            'publish_time' => now()->subHour(),
        ]);

        $this->get('https://www.vusa.test/en/news/lietuviu-naujiena?utm_source=email&lang=en')
            ->assertStatus(301)
            ->assertRedirect($news->publicUrl().'?utm_source=email');

        $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? '',
        ])
            ->get('https://www.vusa.test/en/news/lietuviu-naujiena?utm_source=email&lang=en')
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', $news->publicUrl().'?utm_source=email');
    });

    test('page requested under the wrong language prefix 301 redirects to publicUrl preserving query minus lang', function (): void {
        $page = Page::factory()->for($this->mainTenant)->create([
            'permalink' => 'lietuviu-puslapis',
            'lang' => 'lt',
            'is_active' => true,
        ]);

        $this->get('https://www.vusa.test/en/lietuviu-puslapis?ref=menu&lang=en')
            ->assertStatus(301)
            ->assertRedirect($page->publicUrl().'?ref=menu');

        $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? '',
        ])
            ->get('https://www.vusa.test/en/lietuviu-puslapis?ref=menu&lang=en')
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', $page->publicUrl().'?ref=menu');
    });
});

describe('breadcrumbs navigation scoping and inactive parents (R5-09)', function (): void {
    test('navigationItemId matches only the page tenant and language, never another tenant or inactive item', function (): void {
        $wwwNav = Navigation::factory()->create([
            'url' => '/lt/apie-mus-padalinys',
            'lang' => 'lt',
            'padalinys_id' => $this->mainTenant->id,
            'is_active' => true,
        ]);

        $unitInactiveNav = Navigation::factory()->create([
            'url' => '/lt/apie-mus-padalinys',
            'lang' => 'lt',
            'padalinys_id' => $this->unitTenant->id,
            'is_active' => false,
        ]);

        $unitEnNav = Navigation::factory()->create([
            'url' => '/lt/apie-mus-padalinys',
            'lang' => 'en',
            'padalinys_id' => $this->unitTenant->id,
            'is_active' => true,
        ]);

        $unitPage = Page::factory()->for($this->unitTenant)->create([
            'title' => 'Apie mus',
            'permalink' => 'apie-mus-padalinys',
            'lang' => 'lt',
            'is_active' => true,
        ]);

        // Must NOT match wwwNav, unitInactiveNav, or unitEnNav.
        $this->get($unitPage->publicUrl())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('navigationItemId', null));

        $unitLtNav = Navigation::factory()->create([
            'url' => '/lt/apie-mus-padalinys',
            'lang' => 'lt',
            'padalinys_id' => $this->unitTenant->id,
            'is_active' => true,
        ]);
        // Flush page cache by saving the page.
        $unitPage->touch();

        $this->get($unitPage->publicUrl())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('navigationItemId', $unitLtNav->id));

        expect($wwwNav->id)->not->toBe($unitLtNav->id)
            ->and($unitInactiveNav->id)->not->toBe($unitLtNav->id)
            ->and($unitEnNav->id)->not->toBe($unitLtNav->id);
    });

    test('page breadcrumbs skip inactive parents while keeping active grandparents', function (): void {
        $grandparent = Page::factory()->for($this->mainTenant)->create([
            'title' => 'Senelis',
            'permalink' => 'senelis',
            'lang' => 'lt',
            'is_active' => true,
        ]);

        $inactiveParent = Page::factory()->for($this->mainTenant)->create([
            'title' => 'Juodraštinis tėvas',
            'permalink' => 'juodrastinis-tevas',
            'lang' => 'lt',
            'parent_id' => $grandparent->id,
            'is_active' => false,
        ]);

        $child = Page::factory()->for($this->mainTenant)->create([
            'title' => 'Vaikas',
            'permalink' => 'vaikas',
            'lang' => 'lt',
            'parent_id' => $inactiveParent->id,
            'is_active' => true,
        ]);

        $response = $this->get($child->publicUrl());

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('page.ancestors', 1)
                ->where('page.ancestors.0.id', $grandparent->id)
                ->where('page.ancestors.0.url', $grandparent->publicUrl())
            );

        expect($response->getContent())
            ->toContain($grandparent->publicUrl())
            ->not->toContain('juodrastinis-tevas');
    });

    test('page children build publicUrl without N+1 tenant queries', function (): void {
        $parent = Page::factory()->for($this->unitTenant)->create([
            'title' => 'Skyrius',
            'permalink' => 'skyrius',
            'lang' => 'lt',
            'is_active' => true,
        ]);

        $firstChild = Page::factory()->for($this->unitTenant)->create([
            'parent_id' => $parent->id,
            'lang' => 'lt',
            'is_active' => true,
        ]);

        $countTenantQueries = function () use ($parent): int {
            $parent->touch();
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($parent->publicUrl())->assertOk();
            $queries = DB::getQueryLog();
            DB::disableQueryLog();

            return count(array_filter($queries, fn (array $q) => preg_match('/from ["`]?tenants["`]?/i', $q['query']) === 1));
        };

        $withOneChild = $countTenantQueries();

        Page::factory()->count(3)->for($this->unitTenant)->create([
            'parent_id' => $parent->id,
            'lang' => 'lt',
            'is_active' => true,
        ]);

        $withFourChildren = $countTenantQueries();

        expect($withFourChildren)->toBeLessThanOrEqual($withOneChild);

        $this->get($parent->publicUrl())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('page.children', 4)
                ->where('page.children.0.url', $firstChild->publicUrl())
            );
    });
});
