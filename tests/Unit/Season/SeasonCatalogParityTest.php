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
    $drawn = array_map(fn (string $path): string => basename($path, '.ts'), glob(resource_path('js/Features/Admin/Seasons/tree/ornament/logos/*.ts')) ?: []);

    expect($drawn)->toEqualCanonicalizing(ResolveOrnamentKinds::LOGOS);
});

test('the classic kinds match', function (): void {
    preg_match('/export type OrnamentKind =\s+(.+?);/s', seasonSource('types.ts'), $union);

    expect(quotedIn($union[1]))->toEqualCanonicalizing(ResolveOrnamentKinds::CLASSIC);
});

test('the earned looks and their tiers match', function (string $look, array $tiers): void {
    preg_match("/  {$look}: \\{\\s*everyone: (\\[[^\\]]*\\]),\\s*personal: (\\[[^\\]]*\\]),\\s*padalinys: (\\[[^\\]]*\\]),?\\s*\\}/", seasonSource('premium.ts'), $drawn);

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

test('classics and the open logos are available without the calendar', function (): void {
    preg_match('/export const OPEN_LOGO_KINDS = (\[[^\]]*\])/', seasonSource('types.ts'), $open);

    expect(ResolveOrnamentKinds::basic())->toBe([...ResolveOrnamentKinds::CLASSIC, ...ResolveOrnamentKinds::OPEN_LOGOS])
        ->and(array_intersect(ResolveOrnamentKinds::basic(), ResolveOrnamentKinds::CALENDAR_LOGOS))->toBeEmpty()
        ->and(quotedIn($open[1]))->toBe(ResolveOrnamentKinds::OPEN_LOGOS);
});

test('the calendar puts each calendar logo behind exactly one door', function (): void {
    preg_match('/export const sampleAdventRoster = (\[[^\]]*\])/', seasonSource('sampleAdventRoster.ts'), $mirror);
    preg_match_all("/'logo-[a-z-]+'|\bnull\b/", $mirror[1], $matches);
    $slots = array_map(fn (string $slot): ?string => $slot === 'null' ? null : trim($slot, "'"), $matches[0]);
    $roster = array_values(AdventCalendar::ROSTER);

    expect(AdventCalendar::kinds())->toEqualCanonicalizing(ResolveOrnamentKinds::CALENDAR_LOGOS)
        ->and(array_keys(AdventCalendar::ROSTER))->toBe(range(1, AdventCalendar::DOORS))
        ->and($roster)->toBe(AdventCalendar::kinds())
        ->and($slots)->toBe($roster);
});

test('the featured ornaments unlock on their scheduled days', function (int $day, string $kind): void {
    expect(AdventCalendar::kindFor($day))->toBe($kind);
})->with([
    'pelėda' => [1, 'logo-knf'],
    'varna' => [2, 'logo-varna'],
    'lapė' => [3, 'logo-filf-lape'],
    'medikai' => [4, 'logo-mf'],
    'FF SA laidas' => [6, 'logo-ff-laidas'],
    'peliukas' => [7, 'logo-if'],
    'robotukas' => [10, 'logo-ff'],
    'bebras' => [13, 'logo-gmf'],
    'KF SA' => [19, 'logo-kf-sa'],
    'Klėja' => [24, 'logo-turtle'],
]);

test('the VU SA bauble offers the same colourways on both sides', function (): void {
    preg_match('/export const VUSA_BAUBLE = \\[(.*?)\\] as const;/s', seasonSource('types.ts'), $mirror);
    preg_match_all("/glass: '(#[0-9a-f]{6})'/", $mirror[1], $glass);

    expect($glass[1])->toBe(ResolveOrnamentKinds::VUSA_BAUBLE_COLORS);
});
