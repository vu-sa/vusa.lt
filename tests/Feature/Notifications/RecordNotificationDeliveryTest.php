<?php

use App\Actions\Notifications\RecordNotificationDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

function deliveryAttempt(string $key, array &$delivered, bool $fails = false): Closure
{
    return function () use ($key, &$delivered, $fails): bool {
        return RecordNotificationDelivery::execute($key, function () use ($key, &$delivered, $fails): void {
            if ($fails) {
                throw new RuntimeException("{$key} failed");
            }

            $delivered[] = $key;
        });
    };
}

test('one failing recipient does not stop the others, and only the failure is retried', function (): void {
    $delivered = [];

    expect(function () use (&$delivered): void {
        RecordNotificationDelivery::each([
            deliveryAttempt('first', $delivered, fails: true),
            deliveryAttempt('second', $delivered),
        ]);
    })->toThrow(RuntimeException::class, 'first failed')
        ->and($delivered)->toBe(['second']);

    RecordNotificationDelivery::each([
        deliveryAttempt('first', $delivered),
        deliveryAttempt('second', $delivered),
    ]);

    expect($delivered)->toBe(['second', 'first']);
});

test('a scheduled sweep logs a failure and carries on without throwing', function (): void {
    $delivered = [];

    $sent = RecordNotificationDelivery::each([
        deliveryAttempt('first', $delivered, fails: true),
        deliveryAttempt('second', $delivered),
    ], rethrow: false);

    expect($sent)->toBe(1)->and($delivered)->toBe(['second']);
});

test('pruning drops only delivery records older than the cutoff', function (): void {
    DB::table('notification_deliveries')->insert([
        ['delivery_key' => 'old', 'created_at' => now()->subDays(61)],
        ['delivery_key' => 'recent', 'created_at' => now()->subDays(5)],
    ]);

    RecordNotificationDelivery::prune(now()->subDays(60));

    expect(DB::table('notification_deliveries')->pluck('delivery_key')->all())->toBe(['recent']);
});
