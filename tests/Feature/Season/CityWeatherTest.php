<?php

use App\Models\Tenant;
use App\Services\CityWeather;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

pest()->use(RefreshDatabase::class);

test('heavy snow, cloud cover and the wind are read from the current weather', function (): void {
    Http::fake(['api.open-meteo.com/*' => Http::response(['current' => [
        'weather_code' => 75, 'cloud_cover' => 87.4, 'wind_speed_10m' => 6.34, 'is_day' => 0, 'temperature_2m' => -4.2,
    ]])]);

    expect(app(CityWeather::class)->current())->toBe([
        'city' => 'vilnius', 'snow' => 3, 'condition' => 'snow', 'cloudCover' => 87, 'wind' => 6.3, 'isDay' => false, 'temperature' => -4.2,
    ]);
});

test('each city is looked up at its own coordinates and cached apart', function (): void {
    Http::fake(['api.open-meteo.com/*' => Http::response(['current' => ['weather_code' => 3, 'cloud_cover' => 100, 'wind_speed_10m' => 1, 'is_day' => 1, 'temperature_2m' => 2]])]);

    $weather = app(CityWeather::class);

    expect($weather->current('kaunas'))->city->toBe('kaunas')->condition->toBe('cloudy')
        ->and($weather->current('siauliai'))->city->toBe('siauliai');
    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'latitude=55.9349'));
    Http::assertSentCount(2);
});

test('a failed lookup gives no weather and is not retried until the cache window ends', function (): void {
    Http::fake(['api.open-meteo.com/*' => Http::response('', 500)]);

    $weather = app(CityWeather::class);

    expect($weather->current())->toBeNull()
        ->and($weather->current())->toBeNull();
    Http::assertSentCount(1);
});

test('signed-in people can ask for a VU city\'s weather, and only those cities', function (): void {
    Http::fake(['api.open-meteo.com/*' => Http::response(['current' => ['weather_code' => 0, 'cloud_cover' => 5, 'wind_speed_10m' => 2, 'is_day' => 1, 'temperature_2m' => 1]])]);
    $user = makeUser(Tenant::query()->first());

    $this->actingAs($user)->getJson(route('api.v1.admin.seasonTree.weather', ['city' => 'kaunas']))
        ->assertOk()->assertJsonPath('data.city', 'kaunas')->assertJsonPath('data.condition', 'clear');
    $this->actingAs($user)->getJson(route('api.v1.admin.seasonTree.weather', ['city' => 'riga']))->assertUnprocessable();
});

test('guests get no weather', function (): void {
    $this->getJson(route('api.v1.admin.seasonTree.weather'))->assertUnauthorized();
});
