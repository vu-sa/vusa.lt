<?php

use App\Models\User;
use App\Notifications\CommentPostedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

pest()->use(RefreshDatabase::class);

test('the digest migration keeps the oldest row per notification and recipient', function (): void {
    $migration = require database_path('migrations/2026_12_11_000001_unique_notification_digest_recipients.php');
    $migration->down();

    $user = User::factory()->create();
    $other = User::factory()->create();
    $notificationId = (string) Str::uuid();
    $item = [
        'user_id' => $user->id,
        'notification_id' => $notificationId,
        'notification_class' => CommentPostedNotification::class,
        'category' => 'comment',
        'data' => '{}',
    ];

    $queue = DB::table('notification_digest_queue');
    $firstId = $queue->insertGetId($item);
    $queue->insert($item);
    $otherId = $queue->insertGetId([...$item, 'user_id' => $other->id]);
    $legacyId = $queue->insertGetId([...$item, 'notification_id' => null]);

    $migration->up();

    expect($queue->orderBy('id')->pluck('id')->all())->toBe([$firstId, $otherId, $legacyId])
        ->and($queue->insertOrIgnore($item))->toBe(0);
});
