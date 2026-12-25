<?php

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

test('people who had switched the winter background off get a plain page without the weather', function (bool $on, string $background, bool $heroWeather): void {
    $user = makeUser(Tenant::query()->first());
    $updatedAt = '2026-01-01 12:00:00';
    DB::table('users')->where('id', $user->id)->update([
        'ui_preferences' => json_encode(['seasonal_weather' => $on, 'seasonal_decorations' => false]),
        'updated_at' => $updatedAt,
    ]);

    $migration = require database_path('migrations/2026_12_25_000000_replace_seasonal_weather_preference.php');
    $migration->up();

    $user->refresh();
    expect($user->ui_preferences)->not->toHaveKey('seasonal_weather')
        ->toMatchArray(['background' => $background, 'hero_weather' => $heroWeather, 'seasonal_decorations' => false])
        ->and($user->getRawOriginal('updated_at'))->toBe($updatedAt);

    $migration->down();
    $stored = json_decode($user->refresh()->getRawOriginal('ui_preferences'), true);
    expect($stored['seasonal_weather'] ?? true)->toBe($on)
        ->and($user->getRawOriginal('updated_at'))->toBe($updatedAt);
})->with([
    'off' => [false, 'plain', false],
    'on' => [true, 'auto', true],
]);
