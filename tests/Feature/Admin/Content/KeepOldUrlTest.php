<?php

use App\Models\Calendar;
use App\Models\Institution;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use App\Services\ContentEditorService;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->editor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
});

dataset('the choice', [
    'kept by default' => [[], true],
    'kept' => [['keep_old_url' => true], true],
    'dropped' => [['keep_old_url' => false], false],
]);

test('changing an event address keeps the old one only when asked to', function (array $choice, bool $isKept): void {
    $event = Calendar::factory()->for($this->tenant)->create(['permalink' => ['lt' => 'senas', 'en' => ''], 'date' => '2026-03-10', 'is_draft' => false]);

    asUser($this->editor)->patch(route('calendar.update', $event), [
        'title' => ['lt' => 'Renginys'], 'permalink' => ['lt' => 'naujas'], 'date' => '2026-03-10 10:00:00',
        'tenant_id' => $this->tenant->id, 'is_international' => false, ...$choice,
    ])->assertSessionHasNoErrors();

    expect($event->refresh()->getTranslation('permalink', 'lt'))->toBe('naujas')
        ->and($event->publicUrls()->count())->toBe($isKept ? 1 : 0);
})->with('the choice');

test('changing a news or page address keeps the old one only when asked to', function (string $model, string $route, array $choice, bool $isKept): void {
    $record = $model::factory()->for($this->tenant)->create(['permalink' => 'senas-adresas', 'lang' => 'lt', 'other_lang_id' => null]);
    $payload = Arr::except(json_decode(json_encode(app(ContentEditorService::class)->snapshot($record)), true), ['content_version', 'other_lang_id']);

    asUser($this->editor)->patch(route($route, $record), [...$payload, 'permalink' => 'naujas-adresas', ...$choice])
        ->assertSessionHasNoErrors();

    expect($record->refresh()->permalink)->toBe('naujas-adresas')
        ->and($record->publicUrls()->count())->toBe($isKept ? 1 : 0);
})->with([[News::class, 'news.update'], [Page::class, 'pages.update']])->with('the choice');

test('changing an institution address keeps the old one only when asked to', function (array $choice, bool $isKept): void {
    $institution = Institution::factory()->create(['tenant_id' => $this->tenant->id, 'name' => ['lt' => 'Taryba'], 'alias' => 'senas-adresas']);

    asUser($this->editor)->put(route('institutions.update', $institution), [
        'name' => ['lt' => 'Taryba', 'en' => 'Council'], 'tenant_id' => $this->tenant->id, 'alias' => 'naujas-adresas', ...$choice,
    ])->assertSessionHasNoErrors();

    expect($institution->refresh()->alias)->toBe('naujas-adresas')
        ->and($institution->publicUrls()->count())->toBe($isKept ? 2 : 0);
})->with('the choice');

test('dropping an address also removes the redirect it left behind earlier', function (): void {
    $news = News::factory()->for($this->tenant)->create(['permalink' => 'pirmas', 'lang' => 'lt']);
    $news->update(['permalink' => 'antras']);
    $news->update(['permalink' => 'pirmas']);

    $news->keepsRetiredUrls = false;
    $news->update(['permalink' => 'trecias']);

    expect($news->publicUrls()->pluck('url')->all())->toHaveCount(1)->each->toEndWith('/antras');
});
