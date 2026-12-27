<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\MeetingReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

pest()->use(RefreshDatabase::class);

describe('notifications:meeting-reminders', function (): void {
    test('a failed dispatch is retried and does not stop the other recipients', function (): void {
        $this->travelTo('2026-12-27 10:00:02');
        Log::spy();

        $institution = Institution::factory()->for(Tenant::query()->first())->create();
        $duty = Duty::factory()->for($institution)->create();
        $participants = User::factory()->count(2)->create();
        foreach ($participants as $user) {
            $user->duties()->attach($duty, ['start_date' => today()->subMonth(), 'end_date' => null]);
        }
        Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->addHours(24)]);

        $attempts = [];
        Notification::shouldReceive('send')->times(3)->andReturnUsing(function (User $user, MeetingReminderNotification $notification) use (&$attempts): void {
            $attempts[] = $user->id;

            if (count($attempts) === 1) {
                throw new RuntimeException('Queue unavailable');
            }
        });

        $this->artisan('notifications:meeting-reminders')->assertSuccessful();
        expect($attempts)->toEqualCanonicalizing($participants->modelKeys());
        $this->artisan('notifications:meeting-reminders')->assertSuccessful();

        expect($attempts[2])->toBe($attempts[0]);
        Log::shouldHaveReceived('error')->withArgs(fn ($message, $context) => $message === 'Failed to dispatch meeting reminder'
            && $context['user_id'] === $attempts[0])->once();
    });

    test('sends on the first eligible run and skips the same reminder on the next run', function (int $hoursAhead): void {
        $this->travelTo('2026-12-27 09:30:02');
        Notification::fake();

        $institution = Institution::factory()->for(Tenant::factory()->create())->create();
        $duty = Duty::factory()->for($institution)->create();

        $user = User::factory()->create(['notification_preferences' => ['reminder_settings' => ['meeting_reminder_hours' => [$hoursAhead]]]]);
        $user->duties()->attach($duty, ['start_date' => now()->subMonth(), 'end_date' => null]);

        $meeting = Meeting::factory()->create(['start_time' => now()->addMinutes(30)->addHours($hoursAhead)]);
        $meeting->institutions()->attach($institution->id);

        $this->artisan('notifications:meeting-reminders')->assertSuccessful();
        Notification::assertNothingSent();

        $this->travelTo('2026-12-27 10:00:02');
        $this->artisan('notifications:meeting-reminders')->assertSuccessful();
        Notification::assertSentToTimes($user, MeetingReminderNotification::class, 1);

        Cache::flush();
        $this->travelTo('2026-12-27 10:30:02');
        $this->artisan('notifications:meeting-reminders')->assertSuccessful();

        Notification::assertSentToTimes($user, MeetingReminderNotification::class, 1);
    })->with(['one hour' => 1, '24 hours' => 24]);

    test('catches a missed run after the minute and skips a meeting already starting', function (): void {
        $this->travelTo('2026-12-27 10:30:02');
        Notification::fake();

        $institution = Institution::factory()->for(Tenant::query()->first())->create();
        $duty = Duty::factory()->for($institution)->create();
        $user = User::factory()->create(['notification_preferences' => ['reminder_settings' => ['meeting_reminder_hours' => [1]]]]);
        $user->duties()->attach($duty, ['start_date' => today()->subMonth(), 'end_date' => null]);
        $upcoming = Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-12-27 11:00:00', 'created_at' => now()->subDay()]);
        Meeting::factory()->hasAttached($institution)->create(['start_time' => now()]);

        $this->artisan('notifications:meeting-reminders')->assertSuccessful();

        Notification::assertSentToTimes($user, MeetingReminderNotification::class, 1);
        Notification::assertSentTo($user, MeetingReminderNotification::class, fn (MeetingReminderNotification $notification): bool => $notification->url() === route('meetings.show', $upcoming));
    });

    test('reminds again when a meeting moves to a later start in the next window', function (): void {
        $this->travelTo('2026-12-27 10:00:02');
        Notification::fake();

        $institution = Institution::factory()->for(Tenant::query()->first())->create();
        $duty = Duty::factory()->for($institution)->create();
        $user = User::factory()->create();
        $user->duties()->attach($duty, ['start_date' => today()->subMonth(), 'end_date' => null]);
        $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->addDay()]);

        $this->artisan('notifications:meeting-reminders')->assertSuccessful();
        Notification::assertSentToTimes($user, MeetingReminderNotification::class, 1);

        $meeting->update(['start_time' => now()->addDay()->addMinutes(30)]);
        $this->travelTo('2026-12-27 10:30:02');
        $this->artisan('notifications:meeting-reminders')->assertSuccessful();

        Notification::assertSentToTimes($user, MeetingReminderNotification::class, 2);
    });

    test('by default reminds only 24 hours before, and never about a deleted meeting', function (): void {
        $this->travelTo('2026-12-27 10:00:02');
        Notification::fake();

        $institution = Institution::factory()->for(Tenant::factory()->create())->create();
        $duty = Duty::factory()->for($institution)->create();
        $user = User::factory()->create();
        $user->duties()->attach($duty, ['start_date' => now()->subMonth(), 'end_date' => null]);

        $dayAhead = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->addDay()]);
        $hourAhead = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->addHour()]);
        Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->addHours(12)]);
        Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->addHour()])->delete();

        $this->artisan('notifications:meeting-reminders')->assertSuccessful();

        $remindedAbout = fn (Meeting $meeting): Closure => fn (MeetingReminderNotification $notification): bool => $notification->url() === route('meetings.show', $meeting);

        Notification::assertSentTimes(MeetingReminderNotification::class, 1);
        Notification::assertSentTo($user, MeetingReminderNotification::class, $remindedAbout($dayAhead));
        Notification::assertNotSentTo($user, MeetingReminderNotification::class, $remindedAbout($hourAhead));
    });

    test('catches up long reminders for meetings known at the time and shows the actual time left', function (): void {
        $this->travelTo('2026-11-20 12:00:00');
        Notification::fake();
        $institution = Institution::factory()->for(Tenant::query()->firstOrFail())->create();
        $duty = Duty::factory()->for($institution)->create();
        $user = User::factory()->create(['notification_preferences' => ['reminder_settings' => ['meeting_reminder_hours' => [1, 24]]]]);
        $user->duties()->attach($duty, ['start_date' => now()->subMonth()]);

        $late = Meeting::factory()->hasAttached($institution)->create([
            'start_time' => now()->addHours(22)->addMinutes(15), 'created_at' => now()->subHours(2),
        ]);
        $withinGrace = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->addHours(24)->subMinutes(20)]);
        Meeting::factory()->hasAttached($institution)->create(['start_time' => $late->start_time]);
        Meeting::factory()->hasAttached($institution)->create([
            'start_time' => now()->addHours(20)->addMinutes(59), 'created_at' => now()->subDay(),
        ]);
        Meeting::factory()->hasAttached($institution)->create([
            'start_time' => now()->subMinute(), 'created_at' => now()->subDay(),
        ]);

        $this->artisan('notifications:meeting-reminders')->assertSuccessful();

        Notification::assertSentToTimes($user, MeetingReminderNotification::class, 2);
        $notices = Notification::sent($user, MeetingReminderNotification::class);
        expect($notices->map->url()->all())->toEqualCanonicalizing([
            route('meetings.show', $late), route('meetings.show', $withinGrace),
        ]);
        $notice = $notices->first(fn (MeetingReminderNotification $notification): bool => $notification->url() === route('meetings.show', $late));
        app()->setLocale('en');
        expect($notice->body($user))->toContain('22 hours 15 minutes');
        app()->setLocale('lt');
        expect($notice->body($user))->toContain('22 val. 15 min.');
    });
});
