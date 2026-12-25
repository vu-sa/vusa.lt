<?php

use App\Models\Tenant;
use App\Services\CityWeather;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo('2026-12-10 12:20:00 UTC');
});

/** @param  array<string, mixed>  $overrides */
function observation(string $time = '2026-12-10 12:00:00', array $overrides = []): array
{
    return [
        'observationTimeUtc' => $time, 'airTemperature' => -4.2, 'feelsLikeTemperature' => -8.84, 'windSpeed' => 6.34,
        'cloudCover' => 88, 'conditionCode' => 'cloudy', ...$overrides,
    ];
}

function fakeObservations(array ...$observations): void
{
    Http::fake(['api.meteo.lt/*' => Http::response(['observations' => $observations])]);
}

test('the newest station observation is the current weather', function (): void {
    fakeObservations(
        observation('2026-12-10 12:00:00', ['conditionCode' => 'heavy-snow']),
        observation('2026-12-10 11:00:00', ['airTemperature' => 3]),
    );

    expect(app(CityWeather::class)->current())->toBe([
        'city' => 'vilnius', 'snow' => 3, 'rain' => 0, 'condition' => 'snow', 'cloudCover' => 88,
        'wind' => 6.3, 'isDay' => true, 'temperature' => -4.2, 'feelsLike' => -8.8,
    ]);
});

test('station conditions map to what the page names', function (?string $code, string $condition, int $snow): void {
    fakeObservations(observation(overrides: ['conditionCode' => $code]));

    expect(app(CityWeather::class)->current())->condition->toBe($condition)->snow->toBe($snow);
})->with([
    ['clear', 'clear', 0], ['partly-cloudy', 'clear', 0], ['variable-cloudiness', 'cloudy', 0],
    ['cloudy-with-sunny-intervals', 'cloudy', 0], ['fog', 'fog', 0], ['light-rain', 'rain', 0], ['sleet', 'rain', 0],
    ['light-snow', 'snow', 1], ['snow-showers', 'snow', 2], ['heavy-snow', 'snow', 3], [null, 'cloudy', 0],
]);

test('rain is as strong as its code says, and snow is not rain', function (string $code, int $rain): void {
    fakeObservations(observation(overrides: ['conditionCode' => $code]));

    expect(app(CityWeather::class)->current())->rain->toBe($rain);
})->with([['light-rain', 1], ['rain', 2], ['heavy-rain', 3], ['sleet', 2], ['heavy-snow', 0], ['cloudy', 0]]);

test('a station silent for hours, or without a temperature, has no current weather', function (array $observation): void {
    fakeObservations($observation);

    expect(app(CityWeather::class)->current())->toBeNull();
})->with([
    'silent' => [fn () => observation('2026-12-10 08:00:00')],
    'no temperature' => [fn () => observation(overrides: ['airTemperature' => null])],
]);

test('it is night after sunset', function (): void {
    $this->travelTo('2026-12-10 17:20:00 UTC');
    fakeObservations(observation('2026-12-10 17:00:00'));

    expect(app(CityWeather::class)->current())->isDay->toBeFalse();
});

test('each city is looked up at its own station, once per cache window', function (): void {
    fakeObservations(observation());
    $weather = app(CityWeather::class);

    expect($weather->current('kaunas'))->city->toBe('kaunas')
        ->and($weather->current('siauliai'))->city->toBe('siauliai')
        ->and($weather->current('siauliai'))->city->toBe('siauliai');
    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'stations/siauliu-ams/'));
    Http::assertSentCount(2);
});

test('a failed lookup gives no weather and is not retried until the cache window ends', function (): void {
    Http::fake(['api.meteo.lt/*' => Http::response('', 500)]);
    $weather = app(CityWeather::class);

    expect($weather->current())->toBeNull()
        ->and($weather->current())->toBeNull();
    Http::assertSentCount(1);
});

test('signed-in people can ask for a VU city\'s weather, and only those cities', function (): void {
    fakeObservations(observation(overrides: ['conditionCode' => 'clear']));
    $user = makeUser(Tenant::query()->first());

    $this->actingAs($user)->getJson(route('api.v1.admin.weather.show', ['city' => 'kaunas']))
        ->assertOk()->assertJsonPath('data.city', 'kaunas')->assertJsonPath('data.condition', 'clear')
        ->assertJsonPath('data.feelsLike', -8.8);
    $this->actingAs($user)->getJson(route('api.v1.admin.weather.show', ['city' => 'riga']))->assertUnprocessable();
});

test('guests get no weather', function (): void {
    $this->getJson(route('api.v1.admin.weather.show'))->assertUnauthorized();
});
