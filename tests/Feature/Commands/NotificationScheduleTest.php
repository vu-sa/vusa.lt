<?php

use App\Models\User;
use App\Notifications\TaskOverdueNotification;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;

pest()->use(LazilyRefreshDatabase::class);

test('the early morning maintenance runs after the backup outside the Vilnius clock-change hour', function (): void {
    $events = collect(app(Schedule::class)->events())->keyBy('description');
    $expressions = $events->pluck('expression', 'description');

    expect($expressions->only([
        'database-backup',
        'prune-notifications',
        'sync-fileable-files',
        'check-knowledge-source-urls',
        'refresh-institution-activity-status',
        'prune-reservation-drafts',
        'prune-content-editor-drafts',
        'prune-pending-uploads',
        'rep-metric-snapshot',
    ])->all())->toMatchArray([
        'database-backup' => '30 1 * * *',
        'prune-notifications' => '10 2 * * *',
        'sync-fileable-files' => '15 2 * * 1',
        'check-knowledge-source-urls' => '30 2 * * *',
        'refresh-institution-activity-status' => '30 2 * * *',
        'prune-reservation-drafts' => '30 2 * * *',
        'prune-content-editor-drafts' => '40 2 * * *',
        'prune-pending-uploads' => '45 2 * * *',
        'rep-metric-snapshot' => '50 2 * * *',
    ])
        ->and($events->get('prune-notifications')->withoutOverlapping)->toBeTrue();
});

test('notification pruning applies the read and unread age cutoffs', function (bool $dryRun, string $output): void {
    $this->travelTo('2026-12-26 12:00:00');
    $user = User::factory()->create();

    $notifications = collect([
        'read at 90 days' => [now()->subDays(90), now()],
        'read past 90 days' => [now()->subDays(90)->subSecond(), now()],
        'unread at 90 days' => [now()->subDays(90), null],
        'unread past 90 days' => [now()->subDays(90)->subSecond(), null],
        'unread at 180 days' => [now()->subDays(180), null],
        'unread past 180 days' => [now()->subDays(180)->subSecond(), null],
        'read past 180 days' => [now()->subDays(180)->subSecond(), now()],
    ])->map(fn (array $dates) => $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => TaskOverdueNotification::class,
        'data' => [],
        'created_at' => $dates[0],
        'read_at' => $dates[1],
    ]));

    $this->artisan('notifications:prune', $dryRun ? ['--dry-run' => true] : [])
        ->expectsOutput($output)
        ->assertSuccessful();

    $retained = $dryRun ? $notifications : $notifications->only([
        'read at 90 days', 'unread at 90 days', 'unread past 90 days', 'unread at 180 days',
    ]);
    $expectedIds = $retained->pluck('id')->sort()->values()->all();
    $actualIds = $user->notifications()->reorder('id')->pluck('id')->all();
    expect($actualIds)->toBe($expectedIds);
})->with([
    'prunes expired notifications' => [false, 'Pruned 3 notification(s).'],
    'dry run keeps every notification' => [true, 'Would prune 3 notification(s).'],
]);

test('every scheduled task has its own name and a lock that a crash cannot hold for a day', function (): void {
    $events = collect(app(Schedule::class)->events());

    expect($events->pluck('description')->duplicates()->all())->toBeEmpty()
        ->and($events->filter(fn ($event) => blank($event->description))->count())->toBe(0)
        ->and($events->where('withoutOverlapping', true)->where('expiresAt', 1440)->pluck('description')->all())->toBeEmpty();
});
