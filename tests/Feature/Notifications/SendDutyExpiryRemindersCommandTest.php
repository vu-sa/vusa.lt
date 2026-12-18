<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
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

test('a re-elected holder is not told to hand over', function (): void {
    Notification::fake();
    $duty = Duty::factory()->for(Institution::factory()->for(Tenant::query()->first()))->create();
    [$leaving, $reelected, $returning] = User::factory()->count(3)->create();
    $end = today()->addDays(29);
    foreach ([$leaving, $reelected, $returning] as $user) {
        Dutiable::factory()->forDuty($duty)->forUser($user)->create(['start_date' => today()->subYear(), 'end_date' => $end]);
    }
    Dutiable::factory()->forDuty($duty)->forUser($reelected)->create(['start_date' => $end->copy()->addDay(), 'end_date' => null]);
    Dutiable::factory()->forDuty($duty)->forUser($returning)->create(['start_date' => $end->copy()->addMonths(3), 'end_date' => null]);

    $this->artisan('notifications:duty-expiry-reminders')->assertSuccessful();

    Notification::assertSentToTimes($leaving, DutyExpiringNotification::class, 1);
    Notification::assertSentToTimes($returning, DutyExpiringNotification::class, 1);
    Notification::assertNotSentTo($reelected, DutyExpiringNotification::class);
});

test('ex officio seats do not repeat the reminder of their source duty', function (): void {
    Notification::fake();
    $institution = Institution::factory()->for(Tenant::query()->first())->create();
    [$source, $target] = Duty::factory()->for($institution)->count(2)->create();
    $source->exOfficioTargetDuties()->attach($target);
    $user = User::factory()->create();
    $term = Dutiable::factory()->forDuty($source)->forUser($user)->create(['start_date' => today()->subYear(), 'end_date' => today()->addDays(29)]);
    expect($term->derivedDutiables()->count())->toBe(1);

    $this->artisan('notifications:duty-expiry-reminders')->assertSuccessful();

    Notification::assertSentToTimes($user, DutyExpiringNotification::class, 1);
    Notification::assertSentTo($user, DutyExpiringNotification::class, fn ($reminder) => $reminder->object()['id'] === $source->id);
});
