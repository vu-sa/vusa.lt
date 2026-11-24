<?php

use App\Actions\ResolveOrnamentKinds;
use App\Models\Emblem;
use App\Services\EmblemPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('the migrated emblems match all drawn logo kinds', function (): void {
    $kinds = Emblem::query()->pluck('alias')->map(fn (string $alias): string => 'logo-'.$alias)->all();

    expect($kinds)->toEqualCanonicalizing(ResolveOrnamentKinds::LOGOS);
});

test('emblem text follows the current locale and supports a missing hanging line', function (): void {
    Emblem::factory()->create([
        'alias' => 'test',
        'name' => ['lt' => 'Ženkliukas', 'en' => 'Badge'],
        'description' => ['lt' => 'Metalo ženkliukas.', 'en' => 'A metal badge.'],
    ]);

    app()->setLocale('en');
    $emblems = EmblemPresenter::forKinds();

    expect($emblems['logo-test'])->toBe([
        'name' => 'Badge',
        'description' => 'A metal badge.',
        'hung' => null,
    ])->and($emblems['logo-turtle']['hung'])->toBe('hung Klėja');

    app()->setLocale('lt');

    expect(EmblemPresenter::forKinds()['logo-turtle']['hung'])->toBe('pakabino Klėją');
});
