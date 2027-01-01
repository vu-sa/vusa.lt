<?php

use App\Services\Monitoring\UptimeRobotClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Cache::flush();
    config(['services.uptimerobot.api_key' => 'read-only-key']);
});

function uptimeRobotMonitor(int $id, string $status = 'UP'): array
{
    return ['id' => $id, 'friendlyName' => "Site {$id}", 'url' => "https://site{$id}.test", 'status' => $status, 'lastIncident' => null];
}

test('monitors are mapped with their uptime and last outage, and cached', function (): void {
    Http::fake([
        '*/stats/uptime*' => Http::response(['uptime' => 99.95]),
        '*/v3/monitors*' => Http::response(['nextLink' => null, 'data' => [
            [...uptimeRobotMonitor(1, 'DOWN'), 'lastIncident' => ['startedAt' => '2026-12-30T10:00:00.000Z', 'duration' => 540]],
            uptimeRobotMonitor(2, 'LOOKS_DOWN'),
            uptimeRobotMonitor(3, 'PAUSED'),
            uptimeRobotMonitor(4, 'STARTED'),
            uptimeRobotMonitor(5),
        ]]),
    ]);

    $overview = app(UptimeRobotClient::class)->overview();
    app(UptimeRobotClient::class)->overview();

    expect($overview['state'])->toBe('ok')
        ->and(array_column($overview['monitors'], 'status'))->toBe(['down', 'looks_down', 'paused', 'unknown', 'up'])
        ->and($overview['monitors'][0])->toBe([
            'id' => 1,
            'name' => 'Site 1',
            'address' => 'https://site1.test',
            'href' => 'https://dashboard.uptimerobot.com/monitors/1',
            'status' => 'down',
            'last_outage' => ['started_at' => '2026-12-30T10:00:00.000Z', 'seconds' => 540],
            'uptime' => 99.95,
        ]);
    Http::assertSentCount(6);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer read-only-key'));
});

test('an unreachable UptimeRobot keeps the last known sites but calls none of them working', function (): void {
    Http::fake([
        '*/stats/uptime*' => Http::response(['uptime' => 100]),
        '*/v3/monitors*' => Http::sequence()
            ->push(['data' => [uptimeRobotMonitor(1), uptimeRobotMonitor(2, 'DOWN')]])
            ->pushStatus(500),
    ]);
    $client = app(UptimeRobotClient::class);
    $fetchedAt = $client->overview()['checked_at'];

    $this->travel(10)->minutes();
    $overview = $client->overview();

    expect($overview['state'])->toBe('unavailable')
        ->and($overview['checked_at'])->toBe($fetchedAt)
        ->and(array_column($overview['monitors'], 'status'))->toBe(['unknown', 'unknown'])
        ->and($client->reportsOutage())->toBeFalse();
});

test('a failure with no earlier result gives an empty unavailable overview', function (): void {
    Http::fake(['*' => Http::failedConnection()]);

    expect(app(UptimeRobotClient::class)->overview())
        ->toMatchArray(['state' => 'unavailable', 'checked_at' => null, 'monitors' => []]);
});

test('without a key nothing is requested', function (): void {
    config(['services.uptimerobot.api_key' => null]);
    Http::fake();

    expect(app(UptimeRobotClient::class)->overview())->toBeNull()
        ->and(app(UptimeRobotClient::class)->reportsOutage())->toBeFalse();
    Http::assertNothingSent();
});

test('one load stays within the free plan’s request limit and the next one fills the rest', function (): void {
    Http::fake([
        '*/stats/uptime*' => Http::response(['uptime' => 100]),
        '*/v3/monitors*' => Http::response(['data' => array_map(uptimeRobotMonitor(...), range(1, 12))]),
    ]);
    $client = app(UptimeRobotClient::class);

    $first = $client->overview();
    Http::assertSentCount(9);

    expect(array_filter(array_column($first['monitors'], 'uptime'), is_null(...)))->toHaveCount(4)
        ->and(array_column($client->overview()['monitors'], 'uptime'))->not->toContain(null);
});
