<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\DutyExpiringNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

pest()->use(RefreshDatabase::class);

test('catches a missed duty expiry reminder once per holder and end date', function (): void {
    Notification::fake();
    $institution = Institution::factory()->for(Tenant::query()->first())->create();
    $duty = Duty::factory()->for($institution)->create();
    $user = User::factory()->create();
    $user->duties()->attach($duty, ['start_date' => today()->subMonth(), 'end_date' => today()->addDays(29)]);
    $tooOld = Duty::factory()->for($institution)->create();
    $user->duties()->attach($tooOld, ['start_date' => today()->subMonth(), 'end_date' => today()->addDays(27)]);

    $this->artisan('notifications:duty-expiry-reminders')->assertSuccessful();
    $this->travel(1)->day();
    $this->artisan('notifications:duty-expiry-reminders')->assertSuccessful();

    Notification::assertSentToTimes($user, DutyExpiringNotification::class, 1);
    Notification::assertSentTo($user, DutyExpiringNotification::class, fn ($reminder) => $reminder->object()['id'] === $duty->id);
});
