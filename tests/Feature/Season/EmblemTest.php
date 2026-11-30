<?php

use App\Actions\ResolveOrnamentKinds;
use App\Models\Emblem;
use App\Services\EmblemPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('the migrated emblems match the logos in the picker and calendar', function (): void {
    $kinds = Emblem::query()->pluck('alias')->map(fn (string $alias): string => 'logo-'.$alias)->all();

    expect($kinds)->toEqualCanonicalizing([...ResolveOrnamentKinds::OPEN_LOGOS, ...ResolveOrnamentKinds::CALENDAR_LOGOS]);
});

test('emblem text follows the current locale and supports a missing hanging line', function (): void {
    Emblem::factory()->create([
        'alias' => 'test',
        'name' => ['lt' => 'Ženkliukas', 'en' => 'Badge'],
        'description' => ['lt' => 'Metalo ženkliukas.', 'en' => 'A metal badge.'],
    ]);

    app()->setLocale('en');
    $emblems = EmblemPresenter::forKinds(['logo-test', 'logo-turtle', 'bulb']);

    expect($emblems['logo-test'])->toBe([
        'name' => 'Badge',
        'description' => 'A metal badge.',
        'hung' => null,
    ])->and($emblems['logo-turtle']['hung'])->toBe('hung Klėja')
        ->and(array_keys($emblems))->toBe(['logo-test', 'logo-turtle']);

    app()->setLocale('lt');

    expect(EmblemPresenter::forKinds(['logo-turtle'])['logo-turtle']['hung'])->toBe('pakabino Klėją');
});
