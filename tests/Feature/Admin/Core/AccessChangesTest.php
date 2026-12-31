<?php

use App\Actions\Dutiables\ReconcileExOfficioSeats;
use App\Actions\GetRecentAccessChanges;
use App\Actions\GetUserAccessSummary;
use App\Actions\MergeDuties;
use App\Enums\EmailDelivery;
use App\Enums\NotificationUrgency;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\AccessChangedNotification;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo('2026-09-20 10:00:00');
    $this->tenant = Tenant::query()->first();
    $this->user = User::factory()->create();
});

function giveTerm(User $user, Tenant $tenant, string $start, ?string $end = null): Duty
{
    $duty = Duty::factory()->for(Institution::factory()->for($tenant))->create();
    $user->duties()->attach($duty, ['start_date' => $start, 'end_date' => $end]);

    return $duty;
}

describe('GetRecentAccessChanges', function (): void {
    test('a term starts on its start date', function (): void {
        giveTerm($this->user, $this->tenant, '2026-09-20');

        $changes = GetRecentAccessChanges::execute($this->user, 0);

        expect($changes)->toHaveCount(1)
            ->and($changes[0]['kind'])->toBe('started')
            ->and($changes[0]['effectiveOn'])->toBe('2026-09-20');
    });

    test('a term ends the day after its last day, not on it', function (): void {
        giveTerm($this->user, $this->tenant, '2026-01-01', '2026-09-20');

        expect(GetRecentAccessChanges::execute($this->user, 0))->toBeEmpty();

        $this->travelTo('2026-09-21 10:00:00');
        $changes = GetRecentAccessChanges::execute($this->user, 0);

        expect($changes)->toHaveCount(1)
            ->and($changes[0]['kind'])->toBe('ended')
            ->and($changes[0]['date'])->toBe('2026-09-20')
            ->and($changes[0]['effectiveOn'])->toBe('2026-09-21');
    });

    test('only the window is reported, newest first, and the limit applies', function (): void {
        giveTerm($this->user, $this->tenant, '2026-09-19');
        giveTerm($this->user, $this->tenant, '2026-09-10');
        giveTerm($this->user, $this->tenant, '2026-06-01');

        expect(array_column(GetRecentAccessChanges::execute($this->user, 14), 'effectiveOn'))->toBe(['2026-09-19', '2026-09-10'])
            ->and(GetRecentAccessChanges::execute($this->user, 365, limit: 1))->toHaveCount(1);
    });

    test('a term that began and ended inside the window is both', function (): void {
        giveTerm($this->user, $this->tenant, '2026-09-10', '2026-09-14');

        expect(array_column(GetRecentAccessChanges::execute($this->user, 14), 'kind'))->toBe(['ended', 'started']);
    });

    test('an overlapping handover is hidden even when each term falls outside the other change window', function (): void {
        $duty = giveTerm($this->user, $this->tenant, '2026-01-01', '2026-09-19');
        Dutiable::factory()->forDuty($duty)->forUser($this->user)->create([
            'start_date' => '2026-09-17', 'end_date' => null,
        ]);

        $this->travelTo('2026-09-17 10:00:00');
        expect(GetRecentAccessChanges::execute($this->user, 0))->toBeEmpty();

        $this->travelTo('2026-09-20 10:00:00');
        expect(GetRecentAccessChanges::execute($this->user, 0))->toBeEmpty();
    });

    test('a short term inside a longer one of the same duty changes nothing', function (): void {
        $duty = giveTerm($this->user, $this->tenant, '2026-01-01');
        Dutiable::factory()->forDuty($duty)->forUser($this->user)->create([
            'start_date' => '2026-09-10', 'end_date' => '2026-09-19',
        ]);

        expect(GetRecentAccessChanges::execute($this->user, 14))->toBeEmpty();
    });

    test('a next-day handover is silent and a one-day gap still reports both changes', function (): void {
        $continuous = giveTerm($this->user, $this->tenant, '2026-01-01', '2026-09-19');
        $interrupted = giveTerm($this->user, $this->tenant, '2026-01-01', '2026-09-18');
        foreach ([$continuous, $interrupted] as $duty) {
            Dutiable::factory()->forDuty($duty)->forUser($this->user)->create([
                'start_date' => '2026-09-20', 'end_date' => null,
            ]);
        }

        $changes = GetRecentAccessChanges::execute($this->user, 2);

        expect(array_column($changes, 'dutyName'))->toBe([$interrupted->name, $interrupted->name])
            ->and(array_column($changes, 'kind'))->toBe(['started', 'ended'])
            ->and(array_column($changes, 'effectiveOn'))->toBe(['2026-09-20', '2026-09-19']);
    });

    test('nobody else\'s terms are included', function (): void {
        giveTerm(User::factory()->create(), $this->tenant, '2026-09-20');

        expect(GetRecentAccessChanges::execute($this->user, 14))->toBeEmpty();
    });

    test('a duty merge hides artificial seat boundaries and still reports a real loss of access', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create();
        $kept = Duty::factory()->for($institution)->create();
        $source = Duty::factory()->for($institution)->create();
        $source->exOfficioTargetDuties()->attach($kept);
        $kept->assignableTenants()->attach($this->tenant);
        Dutiable::factory()->forDuty($source)->forUser($this->user)->create([
            'start_date' => '2026-01-01', 'end_date' => null,
        ]);

        $departing = User::factory()->create();
        $term = Dutiable::factory()->forDuty($source)->forUser($departing)->create([
            'start_date' => '2026-01-01', 'end_date' => null,
        ]);
        $term->derivedDutiables()->sole()->update(['tenant_id' => null]);
        ReconcileExOfficioSeats::paused(fn () => $term->update(['end_date' => '2026-09-15']));

        MergeDuties::execute($kept, collect([$source]));

        expect(GetRecentAccessChanges::execute($this->user, 7))->toBeEmpty()
            ->and(collect(GetRecentAccessChanges::execute($departing, 7))->map(fn (array $change) => [
                $change['kind'], $change['effectiveOn'],
            ])->all())->toBe([['ended', '2026-09-20']]);
    });
});

describe('notifications:access-changes', function (): void {
    test('tells a person that a term began today', function (): void {
        Notification::fake();
        giveTerm($this->user, $this->tenant, '2026-09-20');

        $this->artisan('notifications:access-changes')->assertSuccessful();

        Notification::assertSentToTimes($this->user, AccessChangedNotification::class, 1);
    });

    test('tells a person that a term ended yesterday', function (): void {
        Notification::fake();
        giveTerm($this->user, $this->tenant, '2026-01-01', '2026-09-19');

        $this->artisan('notifications:access-changes')->assertSuccessful();

        Notification::assertSentToTimes($this->user, AccessChangedNotification::class, 1);
    });

    test('a whole-unit change is one message, not one per duty', function (): void {
        Notification::fake();
        giveTerm($this->user, $this->tenant, '2026-09-20');
        giveTerm($this->user, $this->tenant, '2026-09-20');
        giveTerm($this->user, $this->tenant, '2026-01-01', '2026-09-19');

        $this->artisan('notifications:access-changes')->assertSuccessful();

        Notification::assertSentToTimes($this->user, AccessChangedNotification::class, 1);
        Notification::assertSentTo($this->user, AccessChangedNotification::class, fn (AccessChangedNotification $notification): bool => count($notification->context($this->user)) === 3);
    });

    test('nothing goes to someone whose terms did not change today', function (): void {
        Notification::fake();
        giveTerm($this->user, $this->tenant, '2026-06-01');
        giveTerm($this->user, $this->tenant, '2026-01-01', '2026-08-01');

        $this->artisan('notifications:access-changes')->assertSuccessful();

        Notification::assertNothingSent();
    });

    test('running it twice in a day does not repeat the notice', function (): void {
        giveTerm($this->user, $this->tenant, '2026-09-20');

        $this->artisan('notifications:access-changes')->assertSuccessful();
        $this->artisan('notifications:access-changes')->assertSuccessful();

        expect($this->user->notifications()->where('type', AccessChangedNotification::class)->count())->toBe(1);
    });

    test('catches missed starts and ends once per effective date across overlapping sweeps', function (): void {
        Notification::fake();
        giveTerm($this->user, $this->tenant, '2026-09-19');
        giveTerm($this->user, $this->tenant, '2026-01-01', '2026-09-17');
        giveTerm($this->user, $this->tenant, '2026-09-17');

        $this->artisan('notifications:access-changes')->assertSuccessful();
        $this->travelTo('2026-09-21 10:00:00');
        $this->artisan('notifications:access-changes')->assertSuccessful();

        expect(Notification::sent($this->user, AccessChangedNotification::class)->map(fn ($notice) => $notice->object()['id'])->all())
            ->toBe(['access-change-2026-09-19', 'access-change-2026-09-18']);
    });

    test('it stays in-app by default without sending email or queueing a digest item', function (): void {
        $notification = new AccessChangedNotification([], '2026-09-20');

        expect($notification->urgency())->toBe(NotificationUrgency::Record)
            ->and($notification->type()->defaultEmail())->toBe(EmailDelivery::Off)
            ->and($notification->via($this->user))->toBe(['database', 'broadcast']);
    });
});

describe('the history on Mano rolės', function (): void {
    test('lists dated starts and ends, newest first', function (): void {
        giveTerm($this->user, $this->tenant, '2026-09-01');
        giveTerm($this->user, $this->tenant, '2025-10-01', '2026-03-31');

        asUserWithInertia($this->user)
            ->get(route('profile.roles'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowMyRoles')
                ->where('access.history', fn ($history) => collect($history)->map(fn ($change) => [$change['kind'], $change['date']])->all() === [
                    ['started', '2026-09-01'],
                    ['ended', '2026-03-31'],
                    ['started', '2025-10-01'],
                ])
            );
    });

    test('is empty when nothing changed in the past year', function (): void {
        giveTerm($this->user, $this->tenant, '2020-01-01');

        asUserWithInertia($this->user)->get(route('profile.roles'))->assertInertia(fn (Assert $page) => $page->has('access.history', 0));
    });
});

test('own duty summaries and history retain the original name override', function (): void {
    $duty = giveTerm($this->user, $this->tenant, '2026-09-20');
    $this->user->dutiables()->where('duty_id', $duty->id)->firstOrFail()->update(['use_original_duty_name' => true]);

    $summary = GetUserAccessSummary::execute($this->user);

    expect($summary['current'][0]['useOriginalDutyName'])->toBeTrue()
        ->and($summary['history'][0]['useOriginalDutyName'])->toBeTrue();
});

test('an error reading one user’s access history leaves the next user eligible', function (): void {
    Notification::fake();
    Exceptions::fake();
    $later = User::factory()->create();
    giveTerm($this->user, $this->tenant, '2026-09-20');
    giveTerm($later, $this->tenant, '2026-09-20');
    $failure = new RuntimeException('Access history unavailable');
    $failedUserId = $this->user->id;
    DB::listen(function (QueryExecuted $query) use ($failedUserId, $failure): void {
        if (str_contains($query->sql, 'dutiables') && in_array($failedUserId, $query->bindings, true)) {
            throw $failure;
        }
    });

    $this->artisan('notifications:access-changes')->assertFailed();

    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception === $failure);
    Notification::assertNotSentTo($this->user, AccessChangedNotification::class);
    Notification::assertSentToTimes($later, AccessChangedNotification::class, 1);
});
