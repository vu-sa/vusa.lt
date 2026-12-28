<?php

use App\Enums\EmailDelivery;
use App\Enums\NotificationCategory;
use App\Enums\NotificationType;
use App\Listeners\QueueNotificationForDigest;
use App\Mail\NotificationDigest;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\NotificationDigestQueue;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\CommentPostedNotification;
use App\Notifications\InstitutionActivityNotification;
use App\Notifications\KeyExpiringNotification;
use App\Notifications\MeetingCreatedNotification;
use App\Notifications\TaskAssignedNotification;
use App\Notifications\TaskOverdueNotification;
use App\Notifications\TaskReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\WebPushChannel;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\Feature\Notifications\NotificationTestHelpers;

pest()->use(RefreshDatabase::class, NotificationTestHelpers::class);

beforeEach(function (): void {
    // The command holds digests during quiet hours, so pin the clock to midday.
    $this->travelTo(now()->setTime(12, 0));
    $this->clearDigestQueue();
});

describe('digest queuing via QueueNotificationForDigest listener', function (): void {
    test('QueueNotificationForDigest queues eligible notifications', function (): void {
        $user = $this->createUserWithPreferences();

        $notification = new CommentPostedNotification(
            'Test comment',
            ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test', 'id' => '1'],
            ['modelClass' => 'User', 'name' => 'Commenter']
        );

        $notification->id = (string) Str::uuid();

        // Simulate the NotificationSending event that triggers QueueNotificationForDigest
        $event = new NotificationSending($user, $notification, 'database');

        app(QueueNotificationForDigest::class)->handle($event);

        expect($this->getDigestQueueItemsForUser($user)->pluck('notification_id')->all())->toBe([$notification->id]);
    });

    test('time-sensitive notifications are not queued for digest', function (): void {
        $user = $this->createUserWithPreferences();

        $task = Task::factory()->create(['due_date' => now()->addDays(3)]);
        $notification = new TaskReminderNotification($task, 3);

        expect($user->emailDeliveryFor(NotificationType::TaskReminder))->toBe(EmailDelivery::Immediate);

        $event = new NotificationSending($user, $notification, 'database');

        app(QueueNotificationForDigest::class)->handle($event);

        // Should NOT be queued
        expect($this->getDigestQueueCountForUser($user))->toBe(0);
    });

    test('notifications are not queued when the type\'s email is off', function (): void {
        $user = $this->createUserWithTypePreference(NotificationType::CommentActivity, ['email' => 'off']);

        $notification = new CommentPostedNotification(
            'Test comment',
            ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test', 'id' => '1'],
            ['modelClass' => 'User', 'name' => 'Commenter']
        );

        $event = new NotificationSending($user, $notification, 'database');

        app(QueueNotificationForDigest::class)->handle($event);

        // Should NOT be queued because user disabled it
        expect($this->getDigestQueueCountForUser($user))->toBe(0);
    });

    test('notifications are not queued when user is globally muted', function (): void {
        $user = $this->createMutedUser(now()->addHours(2));

        $notification = new CommentPostedNotification(
            'Test comment',
            ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test', 'id' => '1'],
            ['modelClass' => 'User', 'name' => 'Commenter']
        );

        $event = new NotificationSending($user, $notification, 'database');

        app(QueueNotificationForDigest::class)->handle($event);

        // Should NOT be queued because user is muted
        expect($this->getDigestQueueCountForUser($user))->toBe(0);
    });

    test('digest items store correct category and data', function (): void {
        $user = $this->createUserWithPreferences();

        $notification = new CommentPostedNotification(
            'Test comment with <strong>HTML</strong>',
            ['modelClass' => 'Task', 'name' => 'My Task', 'url' => '/tasks/123', 'id' => '123'],
            ['modelClass' => 'User', 'name' => 'John Doe']
        );

        $event = new NotificationSending($user, $notification, 'database');

        app(QueueNotificationForDigest::class)->handle($event);

        $item = $this->getDigestQueueItemsForUser($user)->first();

        expect($item->category)->toBe('comment')
            ->and($item->notification_class)->toBe(CommentPostedNotification::class)
            ->and($item->data)->toHaveKeys(['title', 'body', 'excerpt', 'url', 'icon'])
            ->and($item->data['excerpt'])->toBe('Test comment with HTML');
    });

    test('a bell notification still arrives when there is no address for a digest', function (): void {
        $user = User::factory()->create(['email' => null]);
        $notification = new CommentPostedNotification(
            'Test comment',
            ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test'],
            ['modelClass' => 'User', 'name' => 'Commenter'],
        );

        $user->notifyNow($notification, ['database']);

        expect($user->notifications()->count())->toBe(1)
            ->and($this->getDigestQueueCountForUser($user))->toBe(0);
    });
});

describe('digest processing command', function (): void {
    test('discards a queued key reminder if the recipient loses super-admin access', function (): void {
        Mail::fake();
        $admin = makeAdminUser()->refresh();
        $admin->update(['notification_preferences' => [
            'digest_send_hour' => 12,
            'types' => [NotificationType::KeyExpiring->value => ['email' => 'digest']],
        ]]);
        $admin->notifyNow(new KeyExpiringNotification('Mail key', '2026-12-31', 7), ['database']);
        expect($this->getDigestQueueCountForUser($admin))->toBe(1);
        $admin->removeRole(config('permission.super_admin_role_name'));

        $this->artisan('notifications:send-digests')->assertSuccessful();

        Mail::assertNothingSent();
        expect($this->getDigestQueueCountForUser($admin))->toBe(0);
    });

    test('drops queued task reminders that are no longer eligible for digest', function (bool $mute): void {
        Mail::fake();

        $user = $this->createUserWithTypePreference(NotificationType::TaskReminder, ['email' => 'digest']);
        $user->update(['notification_preferences' => [...$user->notification_preferences, 'digest_send_hour' => 12]]);
        $task = Task::factory()->create(['due_date' => now()->addDay()]);
        $user->notifyNow(new TaskReminderNotification($task, 1), ['database']);
        expect($this->getDigestQueueCountForUser($user))->toBe(1);

        if ($mute) {
            $user->muteNotificationsUntil(now()->addHour());
        } else {
            $preferences = $user->notification_preferences;
            $preferences['types'][NotificationType::TaskReminder->value]['email'] = 'off';
            $user->update(['notification_preferences' => $preferences]);
        }

        $this->artisan('notifications:send-digests')->assertSuccessful();

        Mail::assertNothingSent();
        expect($this->getDigestQueueCountForUser($user))->toBe(0);
    })->with(['changed email preference' => [false], 'muted' => [true]]);

    test('clears queued digest items if the recipient loses their last email address', function (): void {
        Mail::fake();

        $user = User::factory()->create(['notification_preferences' => ['digest_send_hour' => 12]]);
        $notification = new CommentPostedNotification(
            'Test comment',
            ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test'],
            ['modelClass' => 'User', 'name' => 'Commenter'],
        );
        $user->notifyNow($notification, ['database']);
        expect($this->getDigestQueueCountForUser($user))->toBe(1);
        $user->update(['email' => null]);

        $this->artisan('notifications:send-digests')->assertSuccessful();

        Mail::assertNothingSent();
        expect($this->getDigestQueueCountForUser($user))->toBe(0);
    });

    test('clears queued digest items once the recipient is deleted', function (): void {
        Mail::fake();

        $user = User::factory()->create(['notification_preferences' => ['digest_send_hour' => 12]]);
        $user->notifyNow(new CommentPostedNotification(
            'Test comment',
            ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test'],
            ['modelClass' => 'User', 'name' => 'Commenter'],
        ), ['database']);
        expect($this->getDigestQueueCountForUser($user))->toBe(1);
        $user->delete();

        $this->artisan('notifications:send-digests')->assertSuccessful();

        Mail::assertNothingSent();
        expect($this->getDigestQueueCountForUser($user))->toBe(0);
    });

    test('command respects user digest frequency setting', function (): void {
        Mail::fake();

        $user = $this->createUserWithPreferences();
        $user->update(['notification_preferences' => ['digest_frequency_hours' => 4]]);

        // Create digest item created 2 hours ago (not enough time passed)
        $item = NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => 'comment',
            'data' => ['title' => 'Test', 'body' => 'Body', 'url' => '/test', 'icon' => '💬'],
        ]);
        $item->forceFill(['created_at' => now()->subHours(2)])->saveQuietly();

        Artisan::call('notifications:send-digests');

        // Digest should NOT be sent yet (only 2 hours passed, user wants 4 hours)
        Mail::assertNothingSent();

        // Item should still be in queue
        expect($this->getDigestQueueCountForUser($user))->toBe(1);
    });

    test('command sends digest when enough time has passed', function (): void {
        Mail::fake();

        $user = $this->createUserWithPreferences();
        $user->update(['notification_preferences' => ['digest_frequency_hours' => 4]]);

        // Create digest item then update created_at directly (not in $fillable)
        $item = NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => 'comment',
            'data' => ['title' => 'Test', 'body' => 'Body', 'url' => '/test', 'icon' => '💬'],
        ]);
        $item->forceFill(['created_at' => now()->subHours(5)])->saveQuietly();

        Artisan::call('notifications:send-digests');

        // Digest SHOULD be queued (NotificationDigest implements ShouldQueue)
        Mail::assertSent(NotificationDigest::class, fn ($mail) => $mail->hasTo($user->notificationEmails()[0]));

        // Item should be deleted from queue
        expect($this->getDigestQueueCountForUser($user))->toBe(0);
    });

    test('processed items are deleted from queue after sending', function (): void {
        Mail::fake();

        $user = $this->createUserWithPreferences();
        $user->update(['notification_preferences' => ['digest_frequency_hours' => 4]]);

        // Create multiple digest items with old created_at
        for ($i = 0; $i < 5; $i++) {
            $item = NotificationDigestQueue::create([
                'user_id' => $user->id,
                'notification_class' => CommentPostedNotification::class,
                'category' => 'comment',
                'data' => ['title' => "Test $i", 'body' => 'Body', 'url' => '/test', 'icon' => '💬'],
            ]);
            $item->forceFill(['created_at' => now()->subHours(5)])->saveQuietly();
        }

        expect($this->getDigestQueueCountForUser($user))->toBe(5);

        Artisan::call('notifications:send-digests');

        // All items should be deleted after processing
        expect($this->getDigestQueueCountForUser($user))->toBe(0);
    });

    test('force-deleting a user cascades to their digest rows', function (): void {
        $user = $this->createUserWithPreferences();
        $item = NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => 'comment',
            'data' => ['title' => 'Test', 'body' => 'Body', 'url' => '/test', 'icon' => '💬'],
        ]);

        $user->forceDelete();

        $this->assertModelMissing($item);
    });

    test('command handles no pending digests gracefully', function (): void {
        Mail::fake();

        // No items in queue
        $this->clearDigestQueue();

        $exitCode = Artisan::call('notifications:send-digests');

        expect($exitCode)->toBe(0);
        Mail::assertNothingSent();
    });

    test('digest email contains all grouped notifications', function (): void {
        $this->travelTo('2026-11-26 13:00:00');
        Mail::fake();

        $user = $this->createUserWithPreferences();
        $user->update(['notification_preferences' => ['digest_frequency_hours' => 4]]);

        // Add notifications from different categories with old timestamps

        $item1 = NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => 'comment',
            'data' => ['title' => 'Comment 1', 'body' => 'Body', 'url' => '/test', 'icon' => '💬'],
        ]);
        $item1->forceFill(['created_at' => now()->subHours(5)])->saveQuietly();

        $item2 = NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => 'comment',
            'data' => ['title' => 'Comment 2', 'body' => 'Body', 'url' => '/test', 'icon' => '💬'],
        ]);
        $item2->forceFill(['created_at' => now()->subHours(5)])->saveQuietly();

        $item3 = NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => TaskAssignedNotification::class,
            'category' => 'task',
            'data' => ['title' => 'Task 1', 'body' => 'Body', 'url' => '/test', 'icon' => '☑️'],
        ]);
        $item3->forceFill(['created_at' => now()->subHours(5)])->saveQuietly();

        Artisan::call('notifications:send-digests');

        Mail::assertSent(NotificationDigest::class,
            // The mail should be queued to the correct user
            function (NotificationDigest $mail) use ($user): bool {
                expect(array_column($mail->groupedItems['comment'], 'title'))->toBe(['Comment 1', 'Comment 2'])
                    ->and(array_column($mail->groupedItems['task'], 'title'))->toBe(['Task 1']);

                return $mail->hasTo($user->notificationEmails()[0]);
            });
    });
});

describe('digest frequency settings', function (): void {
    test('daily digests send at the default or chosen local hour regardless of queue age', function (string $date, ?int $sendHour): void {
        Mail::fake();
        config(['app.timezone' => 'Europe/Vilnius']);
        $hour = $sendHour ?? 15;
        $this->travelTo(Carbon::parse($date, 'Europe/Vilnius')->setTime($hour - 1, 0)->utc());
        $user = $this->createUserWithPreferences($sendHour === null ? [] : ['digest_send_hour' => $sendHour]);
        $item = NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => 'comment',
            'data' => ['title' => 'Test', 'body' => 'Body', 'url' => '/test', 'icon' => '💬'],
        ]);
        $item->forceFill(['created_at' => now()->subDays(2)])->saveQuietly();

        Artisan::call('notifications:send-digests');
        Mail::assertNothingSent();
        expect($this->getDigestQueueCountForUser($user))->toBe(1);

        $item->forceFill(['created_at' => now()])->saveQuietly();
        $this->travelTo(now()->addHour());
        Artisan::call('notifications:send-digests');
        Mail::assertSent(NotificationDigest::class);
        expect($this->getDigestQueueCountForUser($user))->toBe(0);

        Artisan::call('notifications:send-digests');
        Mail::assertSentCount(1);
    })->with([
        'default winter' => ['2026-01-15', null],
        'default spring DST' => ['2026-03-29', null],
        'default autumn DST' => ['2026-10-25', null],
        'custom hour' => ['2026-01-15', 18],
        'first daytime hour' => ['2026-03-29', 7],
        'last daytime hour' => ['2026-10-25', 21],
    ]);

    test('four-hour digests still wait for the oldest item', function (): void {
        Mail::fake();
        $user = $this->createUserWithPreferences(['digest_frequency_hours' => 4]);
        $item = NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => 'comment',
            'data' => ['title' => 'Test', 'body' => 'Body', 'url' => '/test', 'icon' => '💬'],
        ]);
        $item->forceFill(['created_at' => now()->subHours(4)->addMinute()])->saveQuietly();
        Artisan::call('notifications:send-digests');
        Mail::assertNothingSent();

        $item->forceFill(['created_at' => now()->subHours(4)->subMinute()])->saveQuietly();
        Artisan::call('notifications:send-digests');
        Mail::assertSent(NotificationDigest::class);
    });

    test('nothing is sent during quiet hours, then the queue goes out at the first run after', function (): void {
        Mail::fake();

        $user = $this->createUserWithPreferences(['digest_frequency_hours' => 4]);
        $item = NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => 'comment',
            'data' => ['title' => 'Test', 'body' => 'Body', 'url' => '/test', 'icon' => '💬'],
        ]);
        $item->forceFill(['created_at' => now()->subHours(10)])->saveQuietly();

        $this->travelTo(now()->setTimezone(config('app.timezone'))->setTime(23, 0));
        Artisan::call('notifications:send-digests');

        Mail::assertNothingSent();
        expect($this->getDigestQueueCountForUser($user))->toBe(1);

        $this->travelTo(now()->addDay()->setTime(7, 0));
        Artisan::call('notifications:send-digests');

        Mail::assertSent(NotificationDigest::class);
    });

    test('digest items survive a mail transport failure', function (): void {
        $user = $this->createUserWithPreferences(['digest_frequency_hours' => 4]);

        $item = NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => 'comment',
            'data' => ['title' => 'Test', 'body' => 'Body', 'url' => '/test', 'icon' => '💬'],
        ]);
        $item->forceFill(['created_at' => now()->subHours(5)])->saveQuietly();

        $discarded = $item->replicate();
        $discarded->data = ['type' => NotificationType::TestPush->value];
        $discarded->forceFill(['created_at' => now()->subHours(6)])->save();

        // Model the real asymmetry between the two send paths: send() merely enqueues
        // a ShouldQueue mailable and returns successfully even when SMTP is broken,
        // whereas sendNow() delivers inline and therefore surfaces the failure.
        Mail::shouldReceive('to')->andReturnSelf();
        Mail::shouldReceive('send')->andReturnNull();
        Mail::shouldReceive('sendNow')
            ->andThrow(new TransportException('535 Authentication failed'));

        $this->artisan('notifications:send-digests')->assertFailed();

        // The items must still be there. Deleting them on a failed delivery destroys
        // the notifications with no way to recover them — which is what send() did.
        expect($this->getDigestQueueCountForUser($user))->toBe(2);
    });

    test('a malformed digest item fails only its recipient and leaves that queue intact', function (): void {
        Mail::fake();
        $first = $this->createUserWithPreferences(['digest_frequency_hours' => 4]);
        $second = $this->createUserWithPreferences(['digest_frequency_hours' => 4]);

        foreach ([$first, $second] as $user) {
            NotificationDigestQueue::create([
                'user_id' => $user->id,
                'notification_class' => CommentPostedNotification::class,
                'category' => 'comment',
                'data' => $user->is($first) ? ['type' => []] : ['title' => 'Ready', 'body' => 'Body'],
            ])->forceFill(['created_at' => now()->subHours($user->is($first) ? 6 : 5)])->saveQuietly();
        }

        $this->artisan('notifications:send-digests')->assertFailed();

        Mail::assertSentTimes(NotificationDigest::class, 1);
        expect($this->getDigestQueueCountForUser($first))->toBe(1)
            ->and($this->getDigestQueueCountForUser($second))->toBe(0);
    });
});

describe('triplicate prevention', function (): void {
    test('QueueNotificationForDigest only queues once per notification, not per channel', function (): void {
        $user = $this->createUserWithPreferences();

        $notification = new CommentPostedNotification(
            'Test comment',
            ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test', 'id' => '1'],
            ['modelClass' => 'User', 'name' => 'Commenter']
        );

        $listener = app(QueueNotificationForDigest::class);

        // Simulate all 3 channels firing NotificationSending
        foreach (['database', 'broadcast', WebPushChannel::class] as $channel) {
            $event = new NotificationSending($user, $notification, $channel);
            $listener->handle($event);
        }

        // Should only have 1 digest queue entry, not 3
        expect($this->getDigestQueueCountForUser($user))->toBe(1);
    });

    test('a retried bell write queues one digest item for the recipient', function (): void {
        $user = $this->createUserWithPreferences();
        $notification = new CommentPostedNotification(
            'Test comment',
            ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test'],
            ['modelClass' => 'User', 'name' => 'Commenter'],
        );
        $notification->id = (string) Str::uuid();

        $user->notifyNow($notification, ['database']);
        $user->notifyNow($notification, ['database']);

        expect($user->notifications()->whereKey($notification->id)->count())->toBe(1)
            ->and($this->getDigestQueueCountForUser($user))->toBe(1);
    });

    test('non-database channels are skipped by digest listener', function (): void {
        $user = $this->createUserWithPreferences();

        $notification = new CommentPostedNotification(
            'Test comment',
            ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test', 'id' => '1'],
            ['modelClass' => 'User', 'name' => 'Commenter']
        );

        $listener = app(QueueNotificationForDigest::class);

        // Only broadcast channel — should not queue
        $event = new NotificationSending($user, $notification, 'broadcast');
        $listener->handle($event);

        expect($this->getDigestQueueCountForUser($user))->toBe(0);
    });
});

describe('pluralization', function (): void {
    test('TaskOverdueNotification title uses proper pluralization', function (): void {
        $tasks = Task::factory()->count(5)->create(['due_date' => now()->subDay()]);
        $notification = new TaskOverdueNotification($tasks);

        $user = $this->createUserWithPreferences();

        $title = $notification->title($user);

        // Should NOT contain raw pluralization pipe syntax
        expect($title)->not->toContain('|');
        expect($title)->not->toContain('{1}')->not->toContain('[2,9]');

        // Should contain the actual count
        expect($title)->toContain('5');
    });

    test('TaskOverdueNotification title works for single task', function (): void {
        $tasks = Task::factory()->count(1)->create(['due_date' => now()->subDay()]);
        $notification = new TaskOverdueNotification($tasks);

        $user = $this->createUserWithPreferences();

        $title = $notification->title($user);

        expect($title)->not->toContain('|')
            ->toContain('1');
    });
});

describe('digest queue cleanup on read', function (): void {
    test('marking all notifications as read clears digest queue', function (): void {
        Notification::fake();

        $user = $this->createUserWithPreferences();

        // Create digest queue items
        NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => 'comment',
            'data' => ['title' => 'Test', 'body' => 'Body', 'url' => '/test', 'icon' => '💬'],
        ]);
        NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => TaskAssignedNotification::class,
            'category' => 'task',
            'data' => ['title' => 'Task', 'body' => 'Body', 'url' => '/tasks', 'icon' => '☑️'],
        ]);

        expect($this->getDigestQueueCountForUser($user))->toBe(2);

        asUser($user)->post(route('notifications.mark-as-read.all'));

        expect($this->getDigestQueueCountForUser($user))->toBe(0);
    });

    test('marking single notification as read removes matching digest entry', function (): void {
        $user = $this->createUserWithPreferences();

        // Create a database notification directly
        $user->notifications()->create([
            'id' => Str::uuid(),
            'type' => CommentPostedNotification::class,
            'data' => [
                'category' => 'comment',
                'title' => 'Naujas komentaras: Test',
                'body' => 'Comment body',
                'url' => '/test/123',
                'icon' => '💬',
            ],
        ]);

        $dbNotification = $user->unreadNotifications()->first();

        // The digest copy is linked by id; its text is trimmed, so it would not match on content.
        NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_id' => $dbNotification->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => 'comment',
            'data' => ['title' => 'Naujas komentaras: Test', 'body' => 'Comment bo…', 'url' => '/test/123', 'icon' => '💬'],
        ]);

        // Create a non-matching digest queue item (should remain)
        NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => TaskAssignedNotification::class,
            'category' => 'task',
            'data' => ['title' => 'Different notification', 'body' => 'Body', 'url' => '/other', 'icon' => '☑️'],
        ]);

        expect($this->getDigestQueueCountForUser($user))->toBe(2);

        asUser($user)->post(route('notifications.markAsRead', $dbNotification->id));

        // Only the matching entry should be removed
        expect($this->getDigestQueueCountForUser($user))->toBe(1);

        $remaining = $this->getDigestQueueItemsForUser($user)->first();
        expect($remaining->data['title'])->toBe('Different notification');
    });

    test('marking as read only removes one digest entry when same title and url but different body', function (): void {
        $user = $this->createUserWithPreferences();
        $idA = (string) Str::uuid();
        $idB = (string) Str::uuid();

        // Create two notifications with same title and URL but different bodies
        // (e.g. two "Nauja užduotis" notifications for different tasks)
        $user->notifications()->create([
            'id' => $idA,
            'type' => TaskAssignedNotification::class,
            'data' => [
                'category' => 'task',
                'title' => 'Nauja užduotis',
                'body' => 'Tau priskirta nauja užduotis: Task A',
                'url' => '/mano/tasks',
                'icon' => '☑️',
            ],
        ]);

        $user->notifications()->create([
            'id' => $idB,
            'type' => TaskAssignedNotification::class,
            'data' => [
                'category' => 'task',
                'title' => 'Nauja užduotis',
                'body' => 'Tau priskirta nauja užduotis: Task B',
                'url' => '/mano/tasks',
                'icon' => '☑️',
            ],
        ]);

        // Create two digest entries with same title/url but different bodies
        NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_id' => $idA,
            'notification_class' => TaskAssignedNotification::class,
            'category' => 'task',
            'data' => ['title' => 'Nauja užduotis', 'body' => 'Tau priskirta nauja užduotis: Task A', 'url' => '/mano/tasks', 'icon' => '☑️'],
        ]);
        NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_id' => $idB,
            'notification_class' => TaskAssignedNotification::class,
            'category' => 'task',
            'data' => ['title' => 'Nauja užduotis', 'body' => 'Tau priskirta nauja užduotis: Task B', 'url' => '/mano/tasks', 'icon' => '☑️'],
        ]);

        expect($this->getDigestQueueCountForUser($user))->toBe(2);

        // Mark the Task A notification as read (find by body content)
        $taskANotification = $user->unreadNotifications()
            ->get()
            ->first(fn ($n) => str_contains($n->data['body'], 'Task A'));
        asUser($user)->post(route('notifications.markAsRead', $taskANotification->id));

        // Only the Task A digest entry should be removed
        expect($this->getDigestQueueCountForUser($user))->toBe(1);

        $remaining = $this->getDigestQueueItemsForUser($user)->first();
        expect($remaining->data['body'])->toContain('Task B');
    });

    test('deleting notification removes matching digest entry', function (): void {
        $user = $this->createUserWithPreferences();

        $user->notifications()->create([
            'id' => Str::uuid(),
            'type' => CommentPostedNotification::class,
            'data' => [
                'category' => 'comment',
                'title' => 'Test notification',
                'body' => 'Body',
                'url' => '/test/456',
                'icon' => '💬',
            ],
        ]);

        $dbNotification = $user->notifications()->first();

        NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_id' => $dbNotification->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => 'comment',
            'data' => ['title' => 'Test notification', 'body' => 'Body', 'url' => '/test/456', 'icon' => '💬'],
        ]);

        expect($this->getDigestQueueCountForUser($user))->toBe(1);

        asUser($user)->delete(route('notifications.destroy', $dbNotification->id));

        expect($this->getDigestQueueCountForUser($user))->toBe(0);
    });
});

test('notifications:send-digests keeps select query count constant as pending user count grows', function (): void {
    Mail::fake();

    $queueReadyItemForUser = function (): void {
        $user = $this->createUserWithPreferences();
        $user->update(['notification_preferences' => ['digest_frequency_hours' => 4]]);

        $item = NotificationDigestQueue::create([
            'user_id' => $user->id,
            'notification_class' => CommentPostedNotification::class,
            'category' => NotificationCategory::Comment->value,
            'data' => ['title' => 'Comment', 'body' => 'Body', 'url' => '/test', 'icon' => '💬'],
        ]);
        $item->forceFill(['created_at' => now()->subHours(5)])->saveQuietly();
    };

    $runAndCountSelects = function (int $userCount) use ($queueReadyItemForUser): int {
        $this->clearDigestQueue();

        for ($i = 0; $i < $userCount; $i++) {
            $queueReadyItemForUser();
        }

        DB::enableQueryLog();
        try {
            DB::flushQueryLog();
            Artisan::call('notifications:send-digests');

            return collect(DB::getQueryLog())
                ->filter(fn (array $entry): bool => str_starts_with(strtolower(ltrim($entry['query'])), 'select'))
                ->count();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    };

    // Warm up any one-time command/mail infrastructure before comparing N=1 against N=4.
    $runAndCountSelects(1);

    $oneUserSelects = $runAndCountSelects(1);
    $fourUserSelects = $runAndCountSelects(4);

    expect($fourUserSelects)->toBe($oneUserSelects);
    Mail::assertSentCount(6);
});

test('queued activity digest item with empty activity_request_ids is deleted and not mailed', function (): void {
    Mail::fake();

    $user = $this->createUserWithPreferences(['digest_frequency_hours' => 4]);

    $item = NotificationDigestQueue::create([
        'user_id' => $user->id,
        'notification_class' => InstitutionActivityNotification::class,
        'category' => NotificationCategory::Meeting->value,
        'data' => [
            'title' => 'Ar vyko posėdis?',
            'body' => 'Body',
            'url' => '/test',
            'icon' => '🗓️',
            'activity_request_ids' => [],
        ],
    ]);
    $item->forceFill(['created_at' => now()->subHours(5)])->saveQuietly();

    Artisan::call('notifications:send-digests');

    Mail::assertNothingSent();
    expect($this->getDigestQueueCountForUser($user))->toBe(0);
});

test('a digest leaves out meetings deleted or closed to the recipient since they were queued', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $reader = makeTenantUserWithPermissions(['meetings.read.padalinys'], $tenant);
    $reader->update(['notification_preferences' => ['digest_frequency_hours' => 4, 'types' => [NotificationType::MeetingCreated->value => ['email' => 'digest']]]]);
    $meetings = collect([$tenant, $tenant, Tenant::factory()->create()])
        ->map(fn (Tenant $owner): Meeting => Meeting::factory()->hasAttached(Institution::factory()->for($owner))->create());
    [$readable, $deleted, $closed] = $meetings;
    $deleted->delete();
    foreach ($meetings as $meeting) {
        NotificationDigestQueue::create([
            'user_id' => $reader->id,
            'notification_class' => MeetingCreatedNotification::class,
            'category' => 'meeting',
            'data' => (new MeetingCreatedNotification($meeting->load('institutions')))->toArray($reader),
        ])->forceFill(['created_at' => now()->subDays(2)])->saveQuietly();
    }
    Mail::fake();

    Artisan::call('notifications:send-digests');

    Mail::assertSent(NotificationDigest::class, function (NotificationDigest $mail) use ($readable, $deleted, $closed): bool {
        $content = json_encode($mail->groupedItems, JSON_UNESCAPED_SLASHES);

        return str_contains($content, (string) $readable->id)
            && ! str_contains($content, (string) $deleted->id)
            && ! str_contains($content, (string) $closed->id);
    });
    expect($this->getDigestQueueCountForUser($reader))->toBe(0);
});
