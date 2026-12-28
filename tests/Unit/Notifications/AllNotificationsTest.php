<?php

use App\Enums\EmailDelivery;
use App\Enums\MeetingType;
use App\Enums\NotificationCategory;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\Task;
use App\Models\User;
use App\Notifications\AssignedToResourceNotification;
use App\Notifications\DutyExpiringNotification;
use App\Notifications\MeetingReminderNotification;
use App\Notifications\MemberRegistrationNotification;
use App\Notifications\StudentRepRegistrationNotification;
use App\Notifications\TaskAssignedNotification;
use App\Notifications\TaskOverdueNotification;
use App\Notifications\TaskReminderNotification;
use App\Notifications\TestPushNotification;
use App\Notifications\WelcomeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use NotificationChannels\WebPush\WebPushChannel;

pest()->use(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| TaskAssignedNotification Tests
|--------------------------------------------------------------------------
*/

describe('TaskAssignedNotification', function (): void {
    test('has correct category', function (): void {
        $task = Task::factory()->create();
        $notification = new TaskAssignedNotification($task);

        expect($notification->category())->toBe(NotificationCategory::Task);
    });

    test('returns correct title', function (): void {
        $task = Task::factory()->create(['name' => 'Prepare Agenda']);
        $user = User::factory()->create();
        $notification = new TaskAssignedNotification($task);

        expect($notification->title($user))
            ->toBe(__('notifications.task_assigned_title', ['task' => 'Prepare Agenda']))
            ->toContain('Prepare Agenda');
    });

    test('returns body with assigner when provided', function (): void {
        $task = Task::factory()->create();
        $assigner = User::factory()->create(['name' => 'Test Assigner']);
        $user = User::factory()->create();
        $notification = new TaskAssignedNotification($task, $assigner);

        expect($notification->body($user))
            ->toBe(__('notifications.task_assigned_body_with_assigner', ['assigner' => 'Test Assigner']))
            ->toContain('Test Assigner');
    });

    test('returns body without assigner when not provided', function (): void {
        $task = Task::factory()->create();
        $user = User::factory()->create();
        $notification = new TaskAssignedNotification($task);

        expect($notification->body($user))
            ->toBe(__('notifications.task_assigned_body'))
            ->not->toBe('notifications.task_assigned_body');
    });

    test('returns correct url', function (): void {
        $task = Task::factory()->create();
        $notification = new TaskAssignedNotification($task);

        expect($notification->url())->toBe(route('tasks.index'));
    });

    test('returns TASK as modelClass', function (): void {
        $task = Task::factory()->create();
        $notification = new TaskAssignedNotification($task);

        expect($notification->modelClass())->toBe('TASK');
    });

    test('returns subject when assigner is provided', function (): void {
        $task = Task::factory()->create();
        $assigner = User::factory()->create(['name' => 'Test Assigner']);
        $notification = new TaskAssignedNotification($task, $assigner);

        $subject = $notification->subject();
        expect($subject)->toBeArray()
            ->toMatchArray(['modelClass' => 'User', 'name' => 'Test Assigner']);
    });

    test('returns null subject when assigner is not provided', function (): void {
        $task = Task::factory()->create();
        $notification = new TaskAssignedNotification($task);

        expect($notification->subject())->toBeNull();
    });

    test('returns correct object structure', function (): void {
        $task = Task::factory()->create(['name' => 'Test Task']);
        $notification = new TaskAssignedNotification($task);

        $object = $notification->object();
        expect($object)->toBeArray()
            ->toMatchArray(['modelClass' => 'Task', 'name' => 'Test Task', 'id' => $task->id]);
    });

    test('has action buttons', function (): void {
        $task = Task::factory()->create();
        $notification = new TaskAssignedNotification($task);

        $actions = $notification->actions();
        expect($actions)->toBeArray()->not->toBeEmpty();
    });
});

/*
|--------------------------------------------------------------------------
| TaskReminderNotification Tests
|--------------------------------------------------------------------------
*/

describe('TaskReminderNotification', function (): void {
    test('returns a reminder title', function (): void {
        $task = Task::factory()->create(['name' => 'Submit Report']);
        $user = User::factory()->create();
        $notification = new TaskReminderNotification($task, 3);

        expect($notification->title($user))
            ->toBe(__('notifications.task_reminder_title', ['task' => 'Submit Report']))
            ->toContain('Submit Report');
    });

    test('body reports days left', function (): void {
        $task = Task::factory()->create(['name' => 'Important Task']);
        $user = User::factory()->create();
        $notification = new TaskReminderNotification($task, 3);

        expect($notification->body($user))
            ->toBe(__('notifications.task_reminder_body', ['days' => 3]))
            ->toContain('3');
    });

    test('does not support email digest (time-sensitive)', function (): void {
        $task = Task::factory()->create();
        $notification = new TaskReminderNotification($task, 3);

        expect($notification->type()->defaultEmail())->not->toBe(EmailDelivery::Digest);
    });

    test('returns correct object structure', function (): void {
        $task = Task::factory()->create(['name' => 'Test Task']);
        $notification = new TaskReminderNotification($task, 3);

        $object = $notification->object();
        expect($object)->toMatchArray(['modelClass' => 'Task', 'name' => 'Test Task']);
    });
});

/*
|--------------------------------------------------------------------------
| TaskOverdueNotification Tests
|--------------------------------------------------------------------------
*/

describe('TaskOverdueNotification', function (): void {
    test('has correct category', function (): void {
        $tasks = collect([Task::factory()->create()]);
        $notification = new TaskOverdueNotification($tasks);

        expect($notification->category())->toBe(NotificationCategory::Task);
    });

    test('returns title with task count', function (): void {
        $tasks = collect([
            Task::factory()->create(),
            Task::factory()->create(),
        ]);
        $user = User::factory()->create();
        $notification = new TaskOverdueNotification($tasks);

        expect($notification->title($user))
            ->toBe(trans_choice('notifications.task_overdue_title', 2, ['count' => 2]))
            ->toContain('2');
    });

    test('body for single task mentions task name', function (): void {
        $task = Task::factory()->create(['name' => 'Single Overdue Task']);
        $tasks = collect([$task]);
        $user = User::factory()->create();
        $notification = new TaskOverdueNotification($tasks);

        expect($notification->body($user))
            ->toBe(__('notifications.task_overdue_body_single', ['task' => 'Single Overdue Task']))
            ->toContain('Single Overdue Task');
    });

    test('body lists up to three tasks and summarizes overflow count beyond three', function (): void {
        $user = User::factory()->create();
        $threeTasks = collect([
            Task::factory()->create(['name' => 'Task 1']),
            Task::factory()->create(['name' => 'Task 2']),
            Task::factory()->create(['name' => 'Task 3']),
        ]);

        expect(new TaskOverdueNotification($threeTasks)->body($user))
            ->toBe('Task 1, Task 2, Task 3');

        $fiveTasks = $threeTasks->concat([
            Task::factory()->create(['name' => 'Task 4']),
            Task::factory()->create(['name' => 'Task 5']),
        ]);

        expect(new TaskOverdueNotification($fiveTasks)->body($user))
            ->toBe(__('notifications.task_overdue_body_multiple_more', [
                'tasks' => 'Task 1, Task 2, Task 3',
                'count' => 2,
            ]))
            ->toContain('Task 1, Task 2, Task 3')
            ->toContain('2')
            ->not->toContain('Task 4');
    });

    test('uses warning icon', function (): void {
        $tasks = collect([Task::factory()->create()]);
        $notification = new TaskOverdueNotification($tasks);

        expect($notification->icon())->toBe('⚠️');
    });

    test('defaults to digest without push interruption', function (): void {
        $tasks = collect([Task::factory()->create()]);
        $notification = new TaskOverdueNotification($tasks);

        expect($notification->type()->defaultEmail())->toBe(EmailDelivery::Digest)
            ->and($notification->type()->defaultPush())->toBeFalse();
    });
});

/*
|--------------------------------------------------------------------------
| DutyExpiringNotification Tests
|--------------------------------------------------------------------------
*/

describe('DutyExpiringNotification', function (): void {
    test('has correct category', function (): void {
        $duty = Duty::factory()->create();
        $dutiable = Dutiable::factory()->create([
            'duty_id' => $duty->id,
            'end_date' => now()->addDays(30),
        ]);
        $notification = new DutyExpiringNotification($duty, $dutiable, 30);

        expect($notification->category())->toBe(NotificationCategory::Duty);
    });

    test('returns a duty title', function (): void {
        $duty = Duty::factory()->create(['name' => ['lt' => 'Pirmininkas', 'en' => 'Chair']]);
        $dutiable = Dutiable::factory()->create([
            'duty_id' => $duty->id,
            'end_date' => now()->addDays(30),
        ]);
        $user = User::factory()->create();
        $notification = new DutyExpiringNotification($duty, $dutiable, 30);

        expect($notification->title($user))->toContain($duty->name);
    });

    test('body reports the final day in office', function (): void {
        $duty = Duty::factory()->create(['name' => 'Test Duty']);
        $dutiable = Dutiable::factory()->create([
            'duty_id' => $duty->id,
            'end_date' => now()->addDays(30),
        ]);
        $user = User::factory()->create();
        $notification = new DutyExpiringNotification($duty, $dutiable, 30);

        expect($notification->body($user))->toContain($dutiable->end_date->format('Y-m-d'));
    });

    test('returns correct url to duty', function (): void {
        $duty = Duty::factory()->create();
        $dutiable = Dutiable::factory()->create([
            'duty_id' => $duty->id,
            'end_date' => now()->addDays(30),
        ]);
        $notification = new DutyExpiringNotification($duty, $dutiable, 30);

        expect($notification->url())->toBe(route('duties.show', $duty->id));
    });

    test('uses bell icon', function (): void {
        $duty = Duty::factory()->create();
        $dutiable = Dutiable::factory()->create([
            'duty_id' => $duty->id,
            'end_date' => now()->addDays(30),
        ]);
        $notification = new DutyExpiringNotification($duty, $dutiable, 30);

        expect($notification->icon())->toBe('🔔');
    });

    test('returns DUTY as modelClass', function (): void {
        $duty = Duty::factory()->create();
        $dutiable = Dutiable::factory()->create([
            'duty_id' => $duty->id,
            'end_date' => now()->addDays(30),
        ]);
        $notification = new DutyExpiringNotification($duty, $dutiable, 30);

        expect($notification->modelClass())->toBe('DUTY');
    });

    test('does not support email digest', function (): void {
        $duty = Duty::factory()->create();
        $dutiable = Dutiable::factory()->create([
            'duty_id' => $duty->id,
            'end_date' => now()->addDays(30),
        ]);
        $notification = new DutyExpiringNotification($duty, $dutiable, 30);

        expect($notification->type()->defaultEmail())->not->toBe(EmailDelivery::Digest);
    });

    test('returns correct object structure', function (): void {
        $duty = Duty::factory()->create(['name' => 'Test Duty']);
        $dutiable = Dutiable::factory()->create([
            'duty_id' => $duty->id,
            'end_date' => now()->addDays(30),
        ]);
        $notification = new DutyExpiringNotification($duty, $dutiable, 30);

        $object = $notification->object();
        expect($object)->toMatchArray(['modelClass' => 'Duty', 'name' => 'Test Duty', 'id' => $duty->id]);
    });
});

/*
|--------------------------------------------------------------------------
| MeetingReminderNotification Tests
|--------------------------------------------------------------------------
*/

describe('MeetingReminderNotification', function (): void {
    test('skips push if quiet hours end at or after the meeting starts', function (): void {
        $this->travelTo('2026-12-27 22:59:59');
        $user = User::factory()->make([
            'notification_preferences' => ['types' => ['meeting_reminder' => ['email' => 'immediate', 'push' => true]]],
        ]);
        $emailMeeting = Meeting::factory()->make(['type' => MeetingType::Email, 'start_time' => '2026-12-27 23:59:59']);
        $atQuietEnd = Meeting::factory()->make(['type' => MeetingType::InPerson, 'start_time' => '2026-12-28 07:00:00']);
        $laterMeeting = Meeting::factory()->make(['type' => MeetingType::InPerson, 'start_time' => '2026-12-28 10:00:00']);

        $emailReminder = new MeetingReminderNotification($emailMeeting, 1);
        $quietEndReminder = new MeetingReminderNotification($atQuietEnd, 12);
        $laterReminder = new MeetingReminderNotification($laterMeeting, 12);

        expect($emailReminder->via($user))->toBe(['database', 'broadcast', 'mail'])
            ->and($quietEndReminder->via($user))->not->toContain(WebPushChannel::class)
            ->and($laterReminder->via($user))->toContain(WebPushChannel::class)
            ->and($laterReminder->withDelay($user, WebPushChannel::class)?->toDateTimeString())->toBe('2026-12-28 07:00:00');
    });

    test('has correct category', function (): void {
        $meeting = Meeting::factory()->create();
        $notification = new MeetingReminderNotification($meeting, 24);

        expect($notification->category())->toBe(NotificationCategory::Meeting);
    });

    test('returns soon title when 2 hours or less', function (): void {
        $meeting = Meeting::factory()->create();
        $user = User::factory()->create();
        $soon = new MeetingReminderNotification($meeting, 2);
        $regular = new MeetingReminderNotification($meeting, 24);

        expect($soon->title($user))
            ->toBe(__('notifications.meeting_reminder_soon_title', ['meeting' => $soon->object()['name']]))
            ->not->toBe($regular->title($user));
    });

    test('returns regular title when more than 2 hours', function (): void {
        $meeting = Meeting::factory()->create();
        $user = User::factory()->create();
        $notification = new MeetingReminderNotification($meeting, 24);

        expect($notification->title($user))
            ->toBe(__('notifications.meeting_reminder_title', ['meeting' => $notification->object()['name']]));
    });

    test('uses alarm icon when 2 hours or less', function (): void {
        $meeting = Meeting::factory()->create();
        $notification = new MeetingReminderNotification($meeting, 2);

        expect($notification->icon())->toBe('⏰');
    });

    test('uses calendar icon when more than 2 hours', function (): void {
        $meeting = Meeting::factory()->create();
        $notification = new MeetingReminderNotification($meeting, 24);

        expect($notification->icon())->toBe('🗓️');
    });

    test('returns MEETING as modelClass', function (): void {
        $meeting = Meeting::factory()->create();
        $notification = new MeetingReminderNotification($meeting, 24);

        expect($notification->modelClass())->toBe('MEETING');
    });

    test('does not support email digest (time-sensitive)', function (): void {
        $meeting = Meeting::factory()->create();
        $notification = new MeetingReminderNotification($meeting, 24);

        expect($notification->type()->defaultEmail())->not->toBe(EmailDelivery::Digest);
    });

    test('has action buttons', function (): void {
        $meeting = Meeting::factory()->create();
        $notification = new MeetingReminderNotification($meeting, 24);

        $actions = $notification->actions();
        expect($actions)->toBeArray()->not->toBeEmpty();
    });
});

/*
|--------------------------------------------------------------------------
| MemberRegistrationNotification Tests
|--------------------------------------------------------------------------
*/

describe('MemberRegistrationNotification', function (): void {
    test('has correct category', function (): void {
        $institution = Institution::factory()->create();
        $notification = new MemberRegistrationNotification(
            1, 'Test Member', $institution, 'test@example.com', 'form-123'
        );

        expect($notification->category())->toBe(NotificationCategory::Registration);
    });

    test('returns correct title', function (): void {
        $institution = Institution::factory()->create();
        $user = User::factory()->create();
        $notification = new MemberRegistrationNotification(
            1, 'Test Member', $institution, 'test@example.com', 'form-123'
        );

        expect($notification->title($user))->toContain('Test Member');
    });

    test('body names the institution and next steps', function (): void {
        $institution = Institution::factory()->create(['name' => ['lt' => 'VU SA MIF', 'en' => 'VU SR MIF']]);
        $user = User::factory()->create();
        $notification = new MemberRegistrationNotification(
            1, 'Test Member', $institution, 'test@example.com', 'form-123'
        );

        expect($notification->body($user))->toContain($institution->name);
    });

    test('returns correct url to form', function (): void {
        $institution = Institution::factory()->create();
        $notification = new MemberRegistrationNotification(
            1, 'Test Member', $institution, 'test@example.com', 'form-123'
        );

        expect($notification->url())->toBe(route('forms.show', 'form-123'));
    });

    test('returns FORM as modelClass', function (): void {
        $institution = Institution::factory()->create();
        $notification = new MemberRegistrationNotification(
            1, 'Test Member', $institution, 'test@example.com', 'form-123'
        );

        expect($notification->modelClass())->toBe('FORM');
    });

    test('via includes mail channel', function (): void {
        $institution = Institution::factory()->create();
        $user = User::factory()->create();
        $notification = new MemberRegistrationNotification(
            1, 'Test Member', $institution, 'test@example.com', 'form-123'
        );

        $channels = $notification->via($user);
        expect($channels)->toContain('mail');
    });

    test('has action buttons', function (): void {
        $institution = Institution::factory()->create();
        $notification = new MemberRegistrationNotification(
            1, 'Test Member', $institution, 'test@example.com', 'form-123'
        );

        $actions = $notification->actions();
        expect($actions)->toBeArray()->not->toBeEmpty();
    });
});

/*
|--------------------------------------------------------------------------
| StudentRepRegistrationNotification Tests
|--------------------------------------------------------------------------
*/

describe('StudentRepRegistrationNotification', function (): void {
    test('has correct category', function (): void {
        $institution = Institution::factory()->create();
        $notification = new StudentRepRegistrationNotification(
            'reg-123', 'Test Rep', $institution, 'form-123'
        );

        expect($notification->category())->toBe(NotificationCategory::Registration);
    });

    test('returns correct title', function (): void {
        $institution = Institution::factory()->create();
        $user = User::factory()->create();
        $notification = new StudentRepRegistrationNotification(
            'reg-123', 'Test Rep', $institution, 'form-123'
        );

        expect($notification->title($user))->toContain('Test Rep');
    });

    test('body names the institution and next steps', function (): void {
        $institution = Institution::factory()->create(['name' => ['lt' => 'Senatas', 'en' => 'Senate']]);
        $user = User::factory()->create();
        $notification = new StudentRepRegistrationNotification(
            'reg-123', 'Test Rep', $institution, 'form-123'
        );

        expect($notification->body($user))->toContain($institution->name);
    });

    test('returns correct url to form', function (): void {
        $institution = Institution::factory()->create();
        $notification = new StudentRepRegistrationNotification(
            'reg-123', 'Test Rep', $institution, 'form-123'
        );

        expect($notification->url())->toBe(route('forms.show', 'form-123'));
    });

    test('returns FORM as modelClass', function (): void {
        $institution = Institution::factory()->create();
        $notification = new StudentRepRegistrationNotification(
            'reg-123', 'Test Rep', $institution, 'form-123'
        );

        expect($notification->modelClass())->toBe('FORM');
    });

    test('via includes mail channel', function (): void {
        $institution = Institution::factory()->create();
        $user = User::factory()->create();
        $notification = new StudentRepRegistrationNotification(
            'reg-123', 'Test Rep', $institution, 'form-123'
        );

        $channels = $notification->via($user);
        expect($channels)->toContain('mail');
    });
});

/*
|--------------------------------------------------------------------------
| WelcomeNotification Tests
|--------------------------------------------------------------------------
*/

describe('WelcomeNotification', function (): void {
    test('has correct category', function (): void {
        $notification = new WelcomeNotification;

        expect($notification->category())->toBe(NotificationCategory::System);
    });

    test('returns correct title', function (): void {
        $user = User::factory()->create();
        $notification = new WelcomeNotification;

        expect($notification->title($user))
            ->toBe(__('notifications.welcome_title'))
            ->not->toBe('notifications.welcome_title');
    });

    test('body mentions user name', function (): void {
        $user = User::factory()->create(['name' => 'Test User']);
        $notification = new WelcomeNotification;

        expect($notification->body($user))->toContain('Test User');
    });

    test('returns dashboard url', function (): void {
        $notification = new WelcomeNotification;

        expect($notification->url())->toBe(route('dashboard'));
    });

    test('uses celebration icon', function (): void {
        $notification = new WelcomeNotification;

        expect($notification->icon())->toBe('🎉');
    });

    test('does not support email digest', function (): void {
        $notification = new WelcomeNotification;

        expect($notification->type()->defaultEmail())->not->toBe(EmailDelivery::Digest);
    });

    test('has empty actions', function (): void {
        $notification = new WelcomeNotification;

        $actions = $notification->actions();
        expect($actions)->toBeArray()
            ->toBeEmpty();
    });
});

/*
|--------------------------------------------------------------------------
| TestPushNotification Tests
|--------------------------------------------------------------------------
*/

describe('TestPushNotification', function (): void {
    test('has correct category', function (): void {
        $notification = new TestPushNotification;

        expect($notification->category())->toBe(NotificationCategory::System);
    });

    test('returns correct title', function (): void {
        $user = User::factory()->create();
        $notification = new TestPushNotification;

        expect($notification->title($user))
            ->toBe(__('notifications.test_notification_title'))
            ->not->toBe('notifications.test_notification_title');
    });

    test('returns correct body', function (): void {
        $user = User::factory()->create();
        $notification = new TestPushNotification;

        expect($notification->body($user))
            ->toBe(__('notifications.test_notification_body'))
            ->not->toBe('notifications.test_notification_body');
    });

    test('returns profile url', function (): void {
        $notification = new TestPushNotification;

        expect($notification->url())->toBe(route('profile.notifications'));
    });

    test('uses bell icon', function (): void {
        $notification = new TestPushNotification;

        expect($notification->icon())->toBe('🔔');
    });

    test('does not support email digest', function (): void {
        $notification = new TestPushNotification;

        expect($notification->type()->defaultEmail())->not->toBe(EmailDelivery::Digest);
    });
});

/*
|--------------------------------------------------------------------------
| AssignedToResourceNotification Tests
|--------------------------------------------------------------------------
*/

describe('AssignedToResourceNotification', function (): void {
    test('is sent only for reservations, so it sits in the reservation section', function (): void {
        $assigner = ['modelClass' => 'User', 'name' => 'Test'];
        $resource = ['modelClass' => 'Reservation', 'name' => 'Test Res', 'url' => '/test'];
        $notification = new AssignedToResourceNotification($assigner, $resource);

        expect($notification->category())->toBe(NotificationCategory::Reservation);
    });

    test('returns correct title with resource name', function (): void {
        $assigner = ['modelClass' => 'User', 'name' => 'Test'];
        $resource = ['modelClass' => 'Task', 'name' => 'Important Task', 'url' => '/test'];
        $user = User::factory()->create();
        $notification = new AssignedToResourceNotification($assigner, $resource);

        expect($notification->title($user))->toContain('Important Task');
    });

    test('body names the assigner', function (): void {
        $assigner = ['modelClass' => 'User', 'name' => 'Assigner Name'];
        $resource = ['modelClass' => 'Task', 'name' => 'Task Name', 'url' => '/test'];
        $user = User::factory()->create();
        $notification = new AssignedToResourceNotification($assigner, $resource);

        expect($notification->body($user))->toContain('Assigner Name');
    });

    test('uses link icon', function (): void {
        $assigner = ['modelClass' => 'User', 'name' => 'Test'];
        $resource = ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test'];
        $notification = new AssignedToResourceNotification($assigner, $resource);

        expect($notification->icon())->toBe('🔗');
    });

    test('returns assigner as subject', function (): void {
        $assigner = ['modelClass' => 'User', 'name' => 'Assigner Name', 'image' => 'photo.jpg'];
        $resource = ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test'];
        $notification = new AssignedToResourceNotification($assigner, $resource);

        expect($notification->subject())->toBe($assigner);
    });

    test('returns resource as object', function (): void {
        $assigner = ['modelClass' => 'User', 'name' => 'Test'];
        $resource = ['modelClass' => 'Task', 'name' => 'Test Task', 'url' => '/test', 'id' => '123'];
        $notification = new AssignedToResourceNotification($assigner, $resource);

        expect($notification->object())->toBe($resource);
    });

    test('maps modelClass correctly for different resource types', function (): void {
        $assigner = ['modelClass' => 'User', 'name' => 'Test'];

        $reservationResource = ['modelClass' => 'Reservation', 'name' => 'Test', 'url' => '/test'];
        $notification1 = new AssignedToResourceNotification($assigner, $reservationResource);
        expect($notification1->modelClass())->toBe('RESERVATION');

        $taskResource = ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test'];
        $notification2 = new AssignedToResourceNotification($assigner, $taskResource);
        expect($notification2->modelClass())->toBe('TASK');

        $meetingResource = ['modelClass' => 'Meeting', 'name' => 'Test', 'url' => '/test'];
        $notification3 = new AssignedToResourceNotification($assigner, $meetingResource);
        expect($notification3->modelClass())->toBe('MEETING');
    });

    test('is mailed at once, so it is not digested', function (): void {
        $assigner = ['modelClass' => 'User', 'name' => 'Test'];
        $resource = ['modelClass' => 'Task', 'name' => 'Test', 'url' => '/test'];
        $notification = new AssignedToResourceNotification($assigner, $resource);

        expect($notification->type()->defaultEmail())->not->toBe(EmailDelivery::Digest);
    });

    test('renders its email with assignment details', function (): void {
        $assigner = ['modelClass' => 'User', 'name' => 'Rūta'];
        $resource = ['modelClass' => 'Task', 'name' => 'Monthly report', 'url' => 'https://example.test/tasks/1'];
        $notification = new AssignedToResourceNotification($assigner, $resource);

        $rendered = (string) $notification->toMail(new User)->render();

        expect($rendered)->toContain('Rūta')->toContain('Monthly report');
    });
});
