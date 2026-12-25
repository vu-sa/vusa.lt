<?php

use App\Models\Calendar;
use App\Models\News;
use App\Models\Page;
use App\Models\Tag;
use App\Models\Tenant;
use App\Services\Tags\TagPresenter;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->tag = Tag::factory()->create();
});

describe('TagApiController@usage', function (): void {
    test('lists the news, pages and events carrying the tag, newest first and without trashed ones', function (): void {
        $admin = makeUser($this->tenant);
        $admin->duties()->first()->assignRole(ResponsibilitySeeder::FULL_ADMIN);

        $older = News::factory()->for($this->tenant)->create(['title' => 'Senesnė', 'publish_time' => now()->subWeek()]);
        $newer = News::factory()->for($this->tenant)->create(['title' => 'Naujesnė', 'publish_time' => now()->subDay()]);
        $trashed = News::factory()->for($this->tenant)->create(['title' => 'Ištrinta']);
        $page = Page::factory()->for($this->tenant)->create();
        $event = Calendar::factory()->for($this->tenant)->create();

        $this->tag->news()->attach([$older->id, $newer->id, $trashed->id]);
        $this->tag->pages()->attach($page->id);
        $this->tag->calendars()->attach($event->id);
        $trashed->delete();

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.tags.usage', $this->tag))
            ->assertOk()
            ->assertJsonPath('data.news.total', 2)
            ->assertJsonPath('data.news.items.0.title', 'Naujesnė')
            ->assertJsonPath('data.news.items.0.tenant', $this->tenant->shortname)
            ->assertJsonPath('data.news.items.0.edit_url', route('news.edit', $newer))
            ->assertJsonPath('data.news.items.1.title', 'Senesnė')
            ->assertJsonPath('data.pages.total', 1)
            ->assertJsonPath('data.pages.items.0.id', $page->id)
            ->assertJsonPath('data.calendar.total', 1)
            ->assertJsonPath('data.calendar.items.0.id', $event->id);
    });

    test('caps each list and still reports the full count', function (): void {
        $admin = makeUser($this->tenant);
        $admin->duties()->first()->assignRole(ResponsibilitySeeder::FULL_ADMIN);
        $this->tag->news()->attach(News::factory()->for($this->tenant)->count(TagPresenter::USAGE_LIMIT + 1)->create()->modelKeys());

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.tags.usage', $this->tag))
            ->assertJsonPath('data.news.total', TagPresenter::USAGE_LIMIT + 1)
            ->assertJsonCount(TagPresenter::USAGE_LIMIT, 'data.news.items');
    });

    test('is forbidden without permission to update tags', function (): void {
        $this->actingAs(makeUser($this->tenant))
            ->getJson(route('api.v1.admin.tags.usage', $this->tag))
            ->assertForbidden();
    });
});
