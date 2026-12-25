<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Support\MorphMap;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->duty = Duty::factory()->for($this->institution, 'institution')->create();
});

/**
 * dutiables.start_date is NOT NULL, so a bare id-only attach() fails at the
 * DB level -- every attach in these tests needs pivot data alongside the id.
 *
 * @param  list<string>  $userIds
 * @return array<string, array{start_date: Carbon}>
 */
function dutyAttachData(array $userIds): array
{
    return collect($userIds)->mapWithKeys(fn ($id) => [$id => ['start_date' => now()]])->all();
}

test('assigning a future term logs one membership change on the duty and the member', function (): void {
    $user = User::factory()->create();
    $actor = makeAdminUser($this->tenant);

    asUser($actor)->post(route('duties.batchUpdateUsers', $this->duty), [
        'user_changes' => [['user_id' => $user->id, 'action' => 'add', 'start_date' => today()->addWeek()->toDateString()]],
    ])->assertSessionHasNoErrors();

    $dutyActivity = Activity::forSubject($this->duty)->forEvent('relation_updated')->sole();
    $userActivity = Activity::forSubject($user)->forEvent('relation_updated')->sole();

    expect($dutyActivity->properties->get('relation'))->toBe('current_or_upcoming_users')
        ->and($dutyActivity->properties->get('attached')[0]['id'])->toBe($user->id)
        ->and($userActivity->properties->get('relation'))->toBe('current_or_upcoming_duties')
        ->and($userActivity->properties->get('attached')[0]['id'])->toBe($this->duty->id);
});

test('attachAudited logs a relation_updated activity with the attached member', function (): void {
    $userA = User::factory()->create(['name' => 'Jonas Jonaitis']);
    $userB = User::factory()->create(['name' => 'Ona Onaitė']);

    $this->duty->attachAudited('current_or_upcoming_users', dutyAttachData([$userA->id, $userB->id]));

    $activity = Activity::where('subject_type', MorphMap::alias(Duty::class))
        ->where('subject_id', $this->duty->id)
        ->where('event', 'relation_updated')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();

    $attached = collect($activity->properties->get('attached'));
    expect($attached)->toHaveCount(2)
        ->and($attached->pluck('label')->sort()->values()->all())->toBe(['Jonas Jonaitis', 'Ona Onaitė']);
});

test('re-syncing the same members logs no activity', function (): void {
    $user = User::factory()->create();
    $this->duty->attachAudited('current_or_upcoming_users', dutyAttachData([$user->id]));

    $before = Activity::where('subject_type', MorphMap::alias(Duty::class))->where('event', 'relation_updated')->count();

    app(DutyAssignmentService::class)->syncRepresentatives($this->duty, [$user->id]);

    expect(Activity::where('subject_type', MorphMap::alias(Duty::class))->where('event', 'relation_updated')->count())->toBe($before);
});

test('ending a member’s term logs it under detached', function (): void {
    $user = User::factory()->create(['name' => 'Petras Petraitis']);
    $this->duty->users()->attach($user->id, ['start_date' => today()->subMonth()]);

    app(DutyAssignmentService::class)->syncRepresentatives($this->duty, []);

    $activity = Activity::where('subject_type', MorphMap::alias(Duty::class))
        ->where('event', 'relation_updated')
        ->latest('id')
        ->first();

    $detached = collect($activity->properties->get('detached'));
    expect($detached->pluck('label')->all())->toBe(['Petras Petraitis'])
        ->and($activity->properties->get('attached'))->toBe([]);
});

test('a relation not in the allowlist throws instead of silently logging nothing', function (): void {
    expect(fn () => $this->duty->auditRelationChange('roles', fn () => null))
        ->toThrow(InvalidArgumentException::class);
});

test('a duty member change appears on the parent Institution activity feed via root roll-up', function (): void {
    $user = User::factory()->create();

    $this->duty->attachAudited('current_or_upcoming_users', dutyAttachData([$user->id]));

    $activity = Activity::where('subject_type', MorphMap::alias(Duty::class))->where('event', 'relation_updated')->latest('id')->first();

    expect($activity->root_subject_type)->toBe(MorphMap::alias(Institution::class))
        ->and($activity->root_subject_id)->toBe($this->institution->id);
});

describe('duty grants made through the user form', function (): void {
    beforeEach(function (): void {
        $this->coordinator = makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $this->tenant);
        $this->member = makeUser($this->tenant);
        $this->member->update(['name' => 'Rasa Rasaitė']);
        $this->existingDuty = $this->member->current_duties()->first();
    });

    $latestRelationActivity = fn (User $user) => Activity::where('subject_type', MorphMap::alias(User::class))
        ->where('subject_id', $user->id)
        ->where('event', 'relation_updated')
        ->latest('id')
        ->first();

    test('granting a duty logs it against the user', function () use ($latestRelationActivity): void {
        asUser($this->coordinator)->patch(route('users.update', $this->member), [
            'name' => $this->member->name,
            'email' => $this->member->email,
            'current_duties' => [$this->existingDuty->id, $this->duty->id],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $activity = $latestRelationActivity($this->member);

        expect($activity)->not->toBeNull()
            ->and(collect($activity->properties->get('attached'))->pluck('label')->all())
            ->toBe([$this->duty->name]);
    });

    test('revoking a duty is logged even though the pivot is only end-dated', function () use ($latestRelationActivity): void {
        $this->member->duties()->attach($this->duty, ['start_date' => now()->subDay()]);

        asUser($this->coordinator)->patch(route('users.update', $this->member), [
            'name' => $this->member->name,
            'email' => $this->member->email,
            'current_duties' => [$this->existingDuty->id],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $activity = $latestRelationActivity($this->member);

        expect($activity)->not->toBeNull()
            ->and(collect($activity->properties->get('detached'))->pluck('label')->all())
            ->toBe([$this->duty->name]);
    });
});
