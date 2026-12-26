<?php

use App\Enums\EmailDelivery;
use App\Enums\NotificationCategory;
use App\Enums\NotificationType;
use App\Enums\NotificationUrgency;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\Task;
use App\Models\User;
use App\Notifications\ApprovalRequestedNotification;
use App\Notifications\AssignedToResourceNotification;
use App\Notifications\BaseNotification;
use App\Notifications\CommentPostedNotification;
use App\Notifications\DutyExpiringNotification;
use App\Notifications\InstitutionActivityNotification;
use App\Notifications\KeyExpiringNotification;
use App\Notifications\MeetingReminderNotification;
use App\Notifications\TaskAssignedNotification;
use App\Notifications\TaskAutoCompletedNotification;
use App\Notifications\TaskOverdueNotification;
use App\Notifications\TaskReminderNotification;
use App\Notifications\WelcomeNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use NotificationChannels\WebPush\WebPushChannel;

pest()->use(RefreshDatabase::class);

/**
 * @param  array<int, array{label: string, value: string}>  $rows
 */
function expectContextRows(array $rows): void
{
    expect($rows)->not->toBeEmpty()->and(count($rows))->toBeLessThanOrEqual(4);

    foreach ($rows as $row) {
        expect($row)->toHaveKeys(['label', 'value'])
            ->and($row['label'])->toBeString()->not->toBeEmpty()->not->toStartWith('notifications.context.')
            ->and($row['value'])->toBeString()->not->toBeEmpty();
    }
}

describe('base contract', function (): void {
    test('a report-only notification has no actions and no context', function (): void {
        $notification = new WelcomeNotification;

        expect($notification->primaryAction())->toBeNull()
            ->and($notification->secondaryAction())->toBeNull()
            ->and($notification->actions())->toBeEmpty()
            ->and($notification->context(User::factory()->create()))->toBeEmpty();
    });

    test('toArray carries the contract and keeps the derived actions list', function (): void {
        $user = User::factory()->create();
        $notification = new TaskAssignedNotification(Task::factory()->create());

        $data = $notification->toArray($user);

        expect($data)->toHaveKeys(['primaryAction', 'secondaryAction', 'context', 'actions', 'excerpt'])
            ->and($data['excerpt'])->toBeNull()
            ->and($data['primaryAction'])->toBe($notification->primaryAction())
            ->and($data['secondaryAction'])->toBeNull()
            ->and($data['actions'])->toBe([$notification->primaryAction()]);
    });

    test('toDigestItem carries context and the primary action', function (): void {
        $user = User::factory()->create();
        $notification = new TaskReminderNotification(Task::factory()->create(['due_date' => now()->addDays(3)]), 3);

        expect($notification->toDigestItem($user))
            ->toHaveKeys(['context', 'primaryAction'])
            ->and($notification->toDigestItem($user)['primaryAction'])->toBe($notification->primaryAction());
    });

    test('the mail button uses the primary action', function (): void {
        $user = User::factory()->create();
        $notification = new TaskAssignedNotification(Task::factory()->create());

        $mail = $notification->toMail($user);

        expect($mail->actionText)->toBe($notification->primaryAction()['label'])
            ->and($mail->actionUrl)->toBe($notification->primaryAction()['url']);
    });

    test('the only two-action notification is the register-meeting / report-activity pair', function (): void {
        $notification = new InstitutionActivityNotification(new EloquentCollection([InstitutionActivityRequest::factory()->create()]));

        expect($notification->primaryAction())->toHaveKeys(['label', 'url'])
            ->and($notification->secondaryAction())->toHaveKeys(['label', 'url'])
            ->and($notification->actions())->toHaveCount(2);
    });

    test('no notification overrides actions() any more', function (): void {
        $overriding = collect(glob(app_path('Notifications/*Notification.php')))
            ->map(fn (string $file): string => 'App\\Notifications\\'.basename($file, '.php'))
            ->filter(fn (string $class): bool => is_subclass_of($class, BaseNotification::class))
            ->filter(fn (string $class): bool => new ReflectionMethod($class, 'actions')->getDeclaringClass()->getName() !== BaseNotification::class)
            ->values()
            ->all();

        expect($overriding)->toBeEmpty();
    });
});

describe('act-tier context rows', function (): void {
    beforeEach(function (): void {
        $this->user = User::factory()->create();
    });

    test('TaskAssigned lists the institution and deadline', function (): void {
        $institution = Institution::factory()->create();
        $task = Task::factory()->create([
            'taskable_type' => $institution->getMorphClass(),
            'taskable_id' => $institution->id,
            'due_date' => now()->addDays(2),
        ]);

        $rows = new TaskAssignedNotification($task)->context($this->user);

        expectContextRows($rows);
        expect(collect($rows)->pluck('value'))->toContain($institution->name, $task->due_date->format('Y-m-d'));
    });

    test('a blank value is dropped rather than rendered empty', function (): void {
        $task = Task::factory()->create(['due_date' => null]);

        $rows = new TaskReminderNotification($task, 1)->context($this->user);

        expect($rows)->toBeEmpty();
    });

    test('TaskOverdue reports the oldest deadline and how late it is', function (): void {
        $tasks = collect([
            Task::factory()->create(['due_date' => now()->subDays(3)]),
            Task::factory()->create(['due_date' => now()->subDays(10)]),
        ]);

        $rows = new TaskOverdueNotification($tasks)->context($this->user);

        expectContextRows($rows);
        expect(collect($rows)->pluck('value'))->toContain(now()->subDays(10)->format('Y-m-d'));
    });

    test('MeetingReminder lists time and format', function (): void {
        $institution = Institution::factory()->create();
        $meeting = Meeting::factory()->create(['type' => 'remote']);
        $meeting->institutions()->attach($institution);

        $rows = new MeetingReminderNotification($meeting->refresh(), 24)->context($this->user);

        expectContextRows($rows);
        expect(collect($rows)->pluck('value'))->toContain($meeting->start_time->format('Y-m-d H:i'))
            ->not->toContain($institution->name);
    });

    test('InstitutionActivity lists the institution and days without activity', function (): void {
        $institution = Institution::factory()->create();
        $task = Task::factory()->create(['metadata' => ['activity_status' => 'overdue', 'effective_days_since_activity' => 45]]);
        $request = InstitutionActivityRequest::factory()->for($institution)->create(['task_id' => $task->id]);

        $rows = new InstitutionActivityNotification(new EloquentCollection([$request]))->context($this->user);

        expectContextRows($rows);
        expect(collect($rows)->pluck('value'))->toContain($institution->name, '45 d.');
    });

    test('ApprovalRequested only shows the step after the first', function (): void {
        $task = Task::factory()->create();

        expect(new ApprovalRequestedNotification($task, 1)->context($this->user))->toBeEmpty()
            ->and(new ApprovalRequestedNotification($task, 2)->context($this->user))->toHaveCount(1);
    });

    test('AssignedToResource omits facts already in its title and body', function (): void {
        $notification = new AssignedToResourceNotification(
            ['modelClass' => 'User', 'name' => 'Ona Onaitė'],
            ['modelClass' => 'Reservation', 'name' => 'Salė 101', 'url' => '/r/1'],
        );

        $rows = $notification->context($this->user);

        expect($rows)->toBeEmpty();
    });

    test('DutyExpiring only lists the institution', function (): void {
        $duty = Duty::factory()->create();
        $dutiable = Dutiable::factory()->create(['duty_id' => $duty->id, 'end_date' => now()->addDays(30)]);

        $rows = new DutyExpiringNotification($duty, $dutiable, 30)->context($this->user);

        expectContextRows($rows);
        expect(collect($rows)->pluck('value')->all())->toBe([$duty->institution->name]);
    });

    test('CommentPosted does not repeat the object and author in context', function (): void {
        $notification = new CommentPostedNotification(
            'Sveiki',
            ['modelClass' => 'Task', 'name' => 'Užduotis X', 'url' => '/t/1', 'id' => '1'],
            ['modelClass' => 'User', 'name' => 'Jonas Jonaitis'],
        );

        expect($notification->context($this->user))->toBeEmpty();
    });
});

describe('channel policy', function (): void {
    beforeEach(function (): void {
        $this->user = User::factory()->create();
    });

    test('an act-tier notification is in-app, push and immediate email', function (): void {
        $notification = new TaskReminderNotification(Task::factory()->create(['due_date' => now()->addDays(3)]), 3);

        expect($notification->via($this->user))->toBe(['database', 'broadcast', WebPushChannel::class, 'mail']);
    });

    test('a record of something done stays in the app: no push, no email', function (): void {
        $notification = new TaskAutoCompletedNotification(Task::factory()->create(), 'Patvirtinta');

        expect($notification->urgency())->toBe(NotificationUrgency::Record)
            ->and($notification->via($this->user))->toBe(['database', 'broadcast'])
            ->and($this->user->emailDeliveryFor($notification->type()))->toBe(EmailDelivery::Off);
    });

    test('an act notification whose type does not push still emails', function (): void {
        $notification = new AssignedToResourceNotification(
            ['modelClass' => 'User', 'name' => 'Ona'],
            ['modelClass' => 'Reservation', 'name' => 'Salė', 'url' => '/r/1'],
        );

        expect($notification->via($this->user))->toBe(['database', 'broadcast', 'mail']);
    });

    test('a key reminder defaults to immediate email and the bell', function (): void {
        $admin = makeAdminUser()->refresh();
        $notification = new KeyExpiringNotification('Mail key', '2026-12-31', 7);

        expect($notification->category())->toBe(NotificationCategory::System)
            ->and($notification->urgency())->toBe(NotificationUrgency::Act)
            ->and($notification->via($admin))->toBe(['database', 'broadcast', 'mail'])
            ->and($notification->shouldSend($admin, 'database'))->toBeTrue()
            ->and($notification->shouldSend($this->user->refresh(), 'database'))->toBeFalse();
    });

    test('the built-in key title follows the render locale and the action opens expiry settings', function (string $locale, int $days, string $titleKey, string $keyId, string $nameKey): void {
        app()->setLocale('lt');
        $notification = new KeyExpiringNotification('Unused name', '2026-12-31', $days, $keyId);

        app()->setLocale($locale);
        $payload = $notification->toArray(User::factory()->make());

        expect($payload['title'])->toBe(__($titleKey, ['key' => __($nameKey)]))
            ->and($payload['body'])->toContain('2026-12-31')
            ->and($payload['primaryAction'])->toBe([
                'label' => __('notifications.action_update_key_date'),
                'url' => route('settings.keys.edit'),
            ])
            ->and($payload['url'])->toBe(route('settings.keys.edit'));
    })->with(['lt', 'en'])->with([
        'expiring Microsoft login' => [7, 'notifications.key_expiring_title', 'microsoft_login', 'settings.key_expiry.microsoft_login'],
        'expired SharePoint' => [0, 'notifications.key_expired_title', 'sharepoint', 'settings.key_expiry.sharepoint'],
    ]);

    test('the type\'s email choice governs instant mail, and its push choice governs push', function (): void {
        $notification = new TaskReminderNotification(Task::factory()->create(['due_date' => now()->addDays(3)]), 3);

        $this->user->update(['notification_preferences' => ['types' => ['task_reminder' => ['email' => 'digest']]]]);
        expect($notification->via($this->user))->toBe(['database', 'broadcast', WebPushChannel::class]);

        $this->user->update(['notification_preferences' => ['types' => ['task_reminder' => ['email' => 'digest', 'push' => false]]]]);
        expect($notification->via($this->user))->toBe(['database', 'broadcast']);
    });

    test('a globally muted user keeps only the in-app record', function (): void {
        $this->user->muteNotificationsUntil(now()->addHour());
        $notification = new TaskReminderNotification(Task::factory()->create(), 3);

        expect($notification->via($this->user))->toBe(['database', 'broadcast']);
    });

    test('a new task waits for the digest whatever its deadline; reminders carry the urgency', function (): void {
        $task = Task::factory()->create(['due_date' => now()->addDays(3)]);
        $assigned = new TaskAssignedNotification($task);

        expect($this->user->emailDeliveryFor($assigned->type()))->toBe(EmailDelivery::Digest)
            ->and($assigned->via($this->user))->toBe(['database', 'broadcast'])
            ->and($this->user->emailDeliveryFor(new TaskReminderNotification($task, 3)->type()))->toBe(EmailDelivery::Immediate);
    });

    test('a mention asks for a reply, thread activity is only news', function (): void {
        $object = ['modelClass' => 'Task', 'name' => 'Užduotis', 'url' => '/t/1', 'id' => '1'];
        $author = ['modelClass' => 'User', 'name' => 'Jonas'];

        expect(new CommentPostedNotification('x', $object, $author, isMention: true)->type())->toBe(NotificationType::CommentMention)
            ->and(new CommentPostedNotification('x', $object, $author)->type())->toBe(NotificationType::CommentActivity)
            ->and(NotificationType::CommentMention->urgency())->toBe(NotificationUrgency::Act)
            ->and(NotificationType::CommentActivity->urgency())->toBe(NotificationUrgency::Know);
    });

    test('a welcome greeting stays in the app', function (): void {
        $notification = new WelcomeNotification;

        expect($notification->via($this->user))->toBe(['database', 'broadcast'])
            ->and($this->user->emailDeliveryFor($notification->type()))->toBe(EmailDelivery::Off);
    });

    test('push is held until 07:00 during quiet hours and nothing else is delayed', function (): void {
        $notification = new TaskReminderNotification(Task::factory()->create(), 3);

        $this->travelTo(CarbonImmutable::parse('2026-09-20 23:30:00', 'Europe/Vilnius'));
        expect($notification->withDelay($this->user, WebPushChannel::class)->format('Y-m-d H:i'))->toBe('2026-09-21 07:00')
            ->and($notification->withDelay($this->user, 'mail'))->toBeNull()
            ->and($notification->withDelay($this->user, 'database'))->toBeNull();

        $this->travelTo(CarbonImmutable::parse('2026-09-21 12:00:00', 'Europe/Vilnius'));
        expect($notification->withDelay($this->user, WebPushChannel::class))->toBeNull();
    });

    test('the push carries the title and lands on the primary action', function (): void {
        $notification = new TaskAssignedNotification(Task::factory()->create());

        $push = $notification->toWebPush($this->user, null)->toArray();

        expect($push['title'])->toBe($notification->title($this->user))
            ->and($push['data']['unreadCount'])->toBe(1)
            ->and($push['data']['url'])->toBe($notification->primaryAction()['url'])
            ->and($push['actions'][0]['title'])->toBe($notification->primaryAction()['label']);

        $this->user->notifications()->createMany([
            ['id' => (string) str()->uuid(), 'type' => TaskAssignedNotification::class, 'data' => []],
            ['id' => (string) str()->uuid(), 'type' => TaskAssignedNotification::class, 'data' => []],
        ]);

        expect($notification->toWebPush($this->user, null)->toArray()['data']['unreadCount'])->toBe(2);
    });

    test('an ask is pushed with high urgency so Android does not hold it back', function (): void {
        $task = Task::factory()->create(['due_date' => now()->addDays(3)]);

        expect(new TaskReminderNotification($task, 3)->toWebPush($this->user, null)->getOptions())->toMatchArray(['urgency' => 'high'])
            ->and(new TaskAssignedNotification($task)->toWebPush($this->user, null)->getOptions())->toMatchArray(['urgency' => 'normal']);
    });
});

describe('the notification catalog', function (): void {
    test('every configurable type has a label and a "when" line in both locales', function (string $locale): void {
        foreach (NotificationType::configurable() as $type) {
            expect(trans($type->labelKey(), [], $locale))->not->toBe($type->labelKey())
                ->and(trans($type->descriptionKey(), [], $locale))->not->toBe($type->descriptionKey());
        }
    })->with(['lt', 'en']);
});
