<?php

use App\Listeners\DiagnoseHealth;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

it('checks the dedicated health endpoint by default', function (): void {
    config(['app.url' => 'https://www.naujas.vusa.lt']);
    Http::fake([
        'https://www.naujas.vusa.lt/up' => Http::response(status: 200),
    ]);
    Sleep::fake();

    $this->artisan('deployment:health-check', ['--retries' => 1])
        ->assertExitCode(0);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://www.naujas.vusa.lt/up');
});

it('keeps the health endpoint reachable behind staging basic auth', function (): void {
    Event::fake([DiagnosingHealth::class]);

    config([
        'app.env' => 'staging',
        'app.staging_user' => 'staging-user',
        'app.staging_password' => 'staging-password',
    ]);

    $this->get('/up')->assertOk();

    Event::assertDispatched(DiagnosingHealth::class);
});

it('drops the cached verdict before each attempt', function (): void {
    Sleep::fake();
    $seen = [];
    Http::fake(function () use (&$seen) {
        $seen[] = Cache::has(DiagnoseHealth::CACHE_KEY);
        Cache::put(DiagnoseHealth::CACHE_KEY, ['a stale failure'], 30);

        return Http::response(status: count($seen) === 2 ? 200 : 500);
    });
    Cache::put(DiagnoseHealth::CACHE_KEY, ['a stale failure'], 30);

    $this->artisan('deployment:health-check', ['--retries' => 2])->assertSuccessful();

    expect($seen)->toBe([false, false]);
});
