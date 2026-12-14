<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\MeetingReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

pest()->use(RefreshDatabase::class);

describe('notifications:meeting-reminders', function (): void {
    test('a failed dispatch is retried and does not stop the other recipients', function (): void {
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

    test('opting in to one hour sends once when the command repeats in the same window', function (): void {
        Notification::fake();

        $institution = Institution::factory()->for(Tenant::factory()->create())->create();
        $duty = Duty::factory()->for($institution)->create();

        $user = User::factory()->create(['notification_preferences' => ['reminder_settings' => ['meeting_reminder_hours' => [1]]]]);
        $user->duties()->attach($duty, ['start_date' => now()->subMonth(), 'end_date' => null]);

        $meeting = Meeting::factory()->create(['start_time' => now()->addHour()]);
        $meeting->institutions()->attach($institution->id);

        // The half-hour schedule can find the same meeting twice in its one-hour window.
        $this->artisan('notifications:meeting-reminders')->assertSuccessful();
        $this->artisan('notifications:meeting-reminders')->assertSuccessful();

        Notification::assertSentTimes(MeetingReminderNotification::class, 1);
        Notification::assertSentTo($user, MeetingReminderNotification::class);
    });

    test('by default reminds only 24 hours before, and never about a deleted meeting', function (): void {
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
});
