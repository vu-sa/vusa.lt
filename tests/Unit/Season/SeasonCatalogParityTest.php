<?php

use App\Actions\ResolveOrnamentKinds;
use App\Models\TreeOrnament;
use App\Support\AdventCalendar;
use App\Support\OrnamentLooks;

/*
 * The tree's catalogs live twice: in PHP, which validates, and in TypeScript, which draws. These read
 * the TypeScript source so a kind, look or limit added on one side only fails here, not in December.
 */

function seasonSource(string $path): string
{
    return file_get_contents(base_path("resources/js/Features/Admin/Seasons/tree/ornament/{$path}"));
}

/** @return list<string> the quoted strings inside one bracketed list */
function quotedIn(string $list): array
{
    preg_match_all("/'([^']+)'/", $list, $matches);

    return $matches[1];
}

test('every drawn logo is a kind the server accepts, and the other way round', function (): void {
    preg_match_all("/^  '(logo-[a-z-]+)': \\{/m", seasonSource('logoOrnaments.ts'), $drawn);

    expect($drawn[1])->toEqualCanonicalizing(ResolveOrnamentKinds::LOGOS);
});

test('the classic kinds match', function (): void {
    preg_match('/export type OrnamentKind = (.+);/', seasonSource('types.ts'), $union);

    expect(quotedIn($union[1]))->toEqualCanonicalizing(ResolveOrnamentKinds::CLASSIC);
});

test('the earned looks and their tiers match', function (string $look, array $tiers): void {
    preg_match("/  {$look}: \\{ everyone: (\\[[^\\]]*\\]), personal: (\\[[^\\]]*\\]), padalinys: (\\[[^\\]]*\\]) \\}/", seasonSource('premium.ts'), $drawn);

    expect([quotedIn($drawn[1]), quotedIn($drawn[2]), quotedIn($drawn[3])])
        ->toBe([$tiers['everyone'], $tiers['personal'], $tiers['padalinys']]);
})->with([
    'materials' => ['finish', OrnamentLooks::FINISH],
    'strings' => ['cord', OrnamentLooks::CORD],
    'card borders' => ['border', OrnamentLooks::BORDER],
]);

test('the string length limits match', function (): void {
    preg_match('/STRING_LENGTH = \{ min: (\d+), max: (\d+)/', seasonSource('stringPhysics.ts'), $limits);

    expect([(int) $limits[1], (int) $limits[2]])->toBe([TreeOrnament::MIN_STRING_LENGTH, TreeOrnament::MAX_STRING_LENGTH]);
});

test('every calendar door holds a logo the server knows', function (): void {
    expect(AdventCalendar::kinds())->each->toBeIn(ResolveOrnamentKinds::LOGOS)
        ->and(array_keys(AdventCalendar::ROSTER))->toBe(range(1, AdventCalendar::DOORS));
});
