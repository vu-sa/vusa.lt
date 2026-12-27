<?php

use App\Actions\Duties\BuildDutyLineage;
use App\Actions\Duties\FoldPredecessorIntoRename;
use App\Actions\MergeDuties;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\DutyName;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Pivots\Dutiable;
use App\Models\Pivots\DutySuccession;
use App\Models\ResponsibilityExemption;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Support\MorphMap;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->duty = Duty::factory()->for($this->institution)->create([
        'name' => ['lt' => 'Komunikacijos koordinatorius', 'en' => 'Communications Coordinator'],
    ]);
});

function updateDutyPayload(Duty $duty, array $overrides = []): array
{
    return [
        'name' => ['lt' => $duty->getTranslation('name', 'lt'), 'en' => $duty->getTranslation('name', 'en') ?? ''],
        'institution_id' => $duty->institution_id,
        'places_to_occupy' => 1,
        'contacts_grouping' => 'none',
        ...$overrides,
    ];
}

function holdDuty(Duty $duty, User $user, string $start, ?string $end = null): Dutiable
{
    return Dutiable::factory()->create([
        'duty_id' => $duty->id,
        'dutiable_id' => $user->id,
        'dutiable_type' => MorphMap::alias(User::class),
        'start_date' => $start,
        'end_date' => $end,
    ]);
}

describe('archiving', function (): void {
    test('an empty duty can be archived', function (): void {
        asUser($this->admin)->patch(route('duties.archive', $this->duty))->assertSessionHasNoErrors();

        expect($this->duty->fresh()->is_active)->toBeFalse();
    });

    test('a duty someone still holds cannot be archived', function (): void {
        holdDuty($this->duty, User::factory()->create(), now()->subMonth()->toDateString());

        asUser($this->admin)->patch(route('duties.archive', $this->duty))->assertSessionHasErrors('archived_at');

        expect($this->duty->fresh()->is_active)->toBeTrue();
    });

    test('the member wizard no longer offers an inactive duty', function (): void {
        $this->duty->forceFill(['archived_at' => now()])->save();
        $active = Duty::factory()->for($this->institution)->create();

        asUserWithInertia($this->admin)->get(route('duties.updateUsersWizard'))
            ->assertInertia(fn (Assert $page) => $page->where('institutions', function ($institutions) use ($active): bool {
                $dutyIds = collect($institutions)->flatMap(fn ($institution) => collect($institution['duties'] ?? [])->pluck('id'));

                return $dutyIds->contains($active->id) && ! $dutyIds->contains($this->duty->id);
            }));
    });

    test('an inactive duty is not reported as vacant', function (): void {
        $this->duty->forceFill(['archived_at' => now()])->save();

        $response = asUser($this->admin)->getJson(route('api.v1.admin.duties.index', ['filters' => json_encode(['data_quality' => 'vacant'])]))->assertOk();

        expect(collect($response->json('data.items'))->pluck('id'))->not->toContain($this->duty->id);
    });
});

describe('former names', function (): void {
    test('are saved with the duty', function (): void {
        asUser($this->admin)->patch(route('duties.update', $this->duty), updateDutyPayload($this->duty, [
            'name' => ['lt' => 'Ryšių su visuomene koordinatorius', 'en' => 'PR Coordinator'],
            'former_names' => [['name' => ['lt' => 'Komunikacijos koordinatorius', 'en' => 'Communications Coordinator'], 'used_until' => '2026-06-30']],
        ]))->assertSessionHasNoErrors();

        $former = $this->duty->formerNames()->sole();

        expect($former->getTranslation('name', 'lt'))->toBe('Komunikacijos koordinatorius')
            ->and($former->used_until->toDateString())->toBe('2026-06-30');
    });

    test('cannot be dated in the future', function (): void {
        asUser($this->admin)->patch(route('duties.update', $this->duty), updateDutyPayload($this->duty, [
            'former_names' => [['name' => ['lt' => 'Senas'], 'used_until' => now()->addYear()->toDateString()]],
        ]))->assertSessionHasErrors('former_names.0.used_until');
    });

    test('a term reads with the name in force when it began', function (): void {
        DutyName::factory()->for($this->duty)->create(['name' => ['lt' => 'Viešųjų ryšių koordinatorius'], 'used_until' => '2021-06-30']);
        DutyName::factory()->for($this->duty)->create(['name' => ['lt' => 'Informacijos koordinatorius'], 'used_until' => '2018-06-30']);

        app()->setLocale('lt');

        expect($this->duty->nameOn('2017-09-01'))->toBe('Informacijos koordinatorius')
            ->and($this->duty->nameOn('2019-09-01'))->toBe('Viešųjų ryšių koordinatorius')
            ->and($this->duty->nameOn('2024-09-01'))->toBe('Komunikacijos koordinatorius');
    });
});

function linkPredecessor(Duty $successor, Duty $predecessor, string $effectiveOn): void
{
    $successor->predecessors()->attach($predecessor, ['effective_on' => $effectiveOn]);
}

function lineageTermNames(Duty $duty): array
{
    return collect(BuildDutyLineage::execute($duty)['predecessorTerms'])->pluck('name')->sort()->values()->all();
}

describe('predecessors', function (): void {
    beforeEach(function (): void {
        $this->combined = Duty::factory()->for($this->institution)->create([
            'name' => ['lt' => 'Socialinis-akademinis koordinatorius', 'en' => 'Social-academic coordinator'],
            'archived_at' => now(),
        ]);
    });

    test('the duty record lists a linked predecessor and its holders', function (): void {
        holdDuty($this->combined, User::factory()->create(['name' => 'Senas Narys']), '2018-07-01', '2019-06-30');

        asUser($this->admin)->post(route('duties.predecessors.store', $this->duty), ['predecessor_id' => $this->combined->id, 'effective_on' => '2019-07-01'])
            ->assertSessionHasNoErrors();

        asUserWithInertia($this->admin)->get(route('duties.show', $this->duty))
            ->assertInertia(fn (Assert $page) => $page
                ->missing('lineage')
                ->loadDeferredProps('dutyPanels', fn (Assert $reload) => $reload
                    ->where('lineage.events.0.kind', 'took_over')
                    ->where('lineage.events.0.date', '2019-07-01')
                    ->where('lineage.events.0.duties.0.id', $this->combined->id)
                    ->where('lineage.predecessorTerms.0.name', 'Senas Narys')
                    ->where('lineage.predecessorTerms.0.duty_name', 'Socialinis-akademinis koordinatorius')));
    });

    test('a link needs the day the successor took over', function (): void {
        asUser($this->admin)->post(route('duties.predecessors.store', $this->duty), ['predecessor_id' => $this->combined->id])
            ->assertSessionHasErrors('effective_on');
    });

    test('a duty another tenant owns cannot be linked', function (): void {
        $foreign = Duty::factory()->for(Institution::factory()->for(Tenant::query()->whereKeyNot($this->tenant->id)->first()))->create();

        asUser($this->admin)->post(route('duties.predecessors.store', $this->duty), ['predecessor_id' => $foreign->id, 'effective_on' => '2020-01-01'])
            ->assertSessionHasErrors('predecessor_id');

        expect($this->duty->predecessors()->exists())->toBeFalse();
    });

    test('a duty cannot precede itself, nor its successor on the same day', function (): void {
        linkPredecessor($this->combined, $this->duty, '2020-09-01');

        asUser($this->admin)->post(route('duties.predecessors.store', $this->duty), ['predecessor_id' => $this->duty->id, 'effective_on' => '2020-09-01'])
            ->assertSessionHasErrors('predecessor_id');
        asUser($this->admin)->post(route('duties.predecessors.store', $this->duty), ['predecessor_id' => $this->combined->id, 'effective_on' => '2020-09-01'])
            ->assertSessionHasErrors('predecessor_id');
    });

    test('a duty can take its work back from its successor on a later day', function (): void {
        linkPredecessor($this->combined, $this->duty, '2020-09-01');

        asUser($this->admin)->post(route('duties.predecessors.store', $this->duty), ['predecessor_id' => $this->combined->id, 'effective_on' => '2023-09-01'])
            ->assertSessionHasNoErrors();

        expect($this->duty->predecessors()->wherePivot('effective_on', '2023-09-01')->exists())->toBeTrue();
    });

    test('a merged duty shows each predecessor\'s terms from before the merge only', function (): void {
        $academic = Duty::factory()->for($this->institution)->create();
        holdDuty($this->duty, User::factory()->create(['name' => 'Socialinis A']), '2018-07-01', '2019-06-30');
        holdDuty($academic, User::factory()->create(['name' => 'Akademinis A']), '2018-07-01', '2019-06-30');
        holdDuty($academic, User::factory()->create(['name' => 'Akademinis Vėliau']), '2021-07-01');
        linkPredecessor($this->combined, $this->duty, '2019-07-01');
        linkPredecessor($this->combined, $academic, '2019-07-01');

        expect(lineageTermNames($this->combined))->toBe(['Akademinis A', 'Socialinis A']);
    });

    test('a shared predecessor counts through its later handover even when the path cycles', function (): void {
        $otherInstitution = Institution::factory()->for($this->tenant)->create();
        [$shared, $earlier, $later] = Duty::factory()->count(3)->for($otherInstitution)->create()->all();
        $holder = User::factory()->create(['name' => 'Vėlesnė narė']);
        holdDuty($shared, $holder, '2024-06-01', '2024-12-31');
        holdDuty($this->duty, $holder, '2026-01-01', '2026-12-31');
        Cadence::factory()->for($otherInstitution)->create(['start_date' => '2024-01-01', 'end_date' => '2024-12-31']);
        $currentCadence = Cadence::factory()->for($this->institution)->create(['start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        holdDuty($shared, User::factory()->create(['name' => 'Po perdavimo']), '2025-01-02', '2025-06-30');

        linkPredecessor($this->duty, $earlier, '2026-01-01');
        linkPredecessor($this->duty, $later, '2026-01-01');
        linkPredecessor($earlier, $shared, '2024-01-01');
        linkPredecessor($later, $shared, '2025-01-01');
        linkPredecessor($shared, $earlier, '2024-01-01');

        asUserWithInertia($this->admin)->get(route('duties.show', $this->duty))
            ->assertInertia(fn (Assert $page) => $page
                ->where('duty.users.0.cadences', [['id' => $currentCadence->id, 'ordinal' => 2]])
                ->loadDeferredProps('dutyPanels', fn (Assert $reload) => $reload
                    ->has('lineage.predecessorTerms', 1)
                    ->where('lineage.predecessorTerms.0.name', 'Vėlesnė narė')));
    });

    test('a duty split back into its earlier parts gets the merged terms, not its partner\'s', function (): void {
        $academic = Duty::factory()->for($this->institution)->create();
        holdDuty($this->duty, User::factory()->create(['name' => 'Socialinis Pirmas']), '2017-07-01', '2019-06-30');
        holdDuty($academic, User::factory()->create(['name' => 'Akademinis Pirmas']), '2017-07-01', '2019-06-30');
        holdDuty($this->combined, User::factory()->create(['name' => 'Bendras']), '2019-07-01', '2022-06-30');
        holdDuty($this->duty, User::factory()->create(['name' => 'Socialinis Antras']), '2022-07-01');
        linkPredecessor($this->combined, $this->duty, '2019-07-01');
        linkPredecessor($this->combined, $academic, '2019-07-01');
        linkPredecessor($this->duty, $this->combined, '2022-07-01');
        linkPredecessor($academic, $this->combined, '2022-07-01');

        expect(lineageTermNames($this->duty))->toBe(['Bendras']);
    });

    test('a split duty follows the chain back through its predecessor', function (): void {
        $original = Duty::factory()->for($this->institution)->create();
        holdDuty($original, User::factory()->create(['name' => 'Pirmtakės Pirmtakė']), '2015-07-01', '2017-06-30');
        holdDuty($this->combined, User::factory()->create(['name' => 'Bendras']), '2017-07-01', '2020-06-30');
        linkPredecessor($this->combined, $original, '2017-07-01');
        linkPredecessor($this->duty, $this->combined, '2020-07-01');

        expect(lineageTermNames($this->duty))->toBe(['Bendras', 'Pirmtakės Pirmtakė']);
    });

    test('linking needs the right to edit the duty', function (): void {
        asUser(makeUser($this->tenant))->post(route('duties.predecessors.store', $this->duty), ['predecessor_id' => $this->combined->id, 'effective_on' => '2020-01-01'])
            ->assertForbidden();
    });

    test('unlinking only reaches this duty\'s own links', function (): void {
        $other = Duty::factory()->for($this->institution)->create();
        linkPredecessor($other, $this->combined, '2020-09-01');
        $linkId = $other->predecessors()->first()->pivot->id;

        asUser($this->admin)->delete(route('duties.predecessors.destroy', [$this->duty, $linkId]))->assertNotFound();

        expect($other->predecessors()->exists())->toBeTrue();
    });

    test('merging duties carries former names and dated links over to the kept duty', function (): void {
        $twin = Duty::factory()->for($this->institution)->create();
        DutyName::factory()->for($twin)->create();
        linkPredecessor($twin, $this->combined, '2020-09-01');
        linkPredecessor($this->duty, $this->combined, '2020-09-01');

        MergeDuties::execute($this->duty, collect([$twin]));

        expect($this->duty->formerNames()->count())->toBe(1)
            ->and($this->duty->predecessors()->pluck('duties.id')->all())->toBe([$this->combined->id])
            ->and($this->duty->predecessors()->first()->pivot->effective_on->toDateString())->toBe('2020-09-01')
            ->and(DB::table('duty_successions')->where('successor_id', $twin->id)->exists())->toBeFalse();
    });
});

describe('folding a link into a rename', function (): void {
    beforeEach(function (): void {
        $this->oldName = Duty::factory()->for($this->institution)->create([
            'name' => ['lt' => 'Informacijos koordinatorius', 'en' => 'Information Coordinator'],
        ]);
        $this->term = holdDuty($this->oldName, User::factory()->create(), '2018-07-01', '2020-06-30');
        linkPredecessor($this->duty, $this->oldName, '2020-07-01');
        $this->linkId = $this->duty->predecessors()->first()->pivot->id;
    });

    test('moves the terms and nested duties onto the successor and keeps the old name', function (): void {
        $nested = Duty::factory()->for($this->institution)->create(['base_duty_id' => $this->oldName->id]);

        asUser($this->admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]))
            ->assertSessionHasNoErrors();

        $former = $this->duty->formerNames()->sole();

        expect(Duty::query()->find($this->oldName->id))->toBeNull()
            ->and($this->term->fresh()->duty_id)->toBe($this->duty->id)
            ->and($nested->fresh()->base_duty_id)->toBe($this->duty->id)
            ->and($former->getTranslation('name', 'lt'))->toBe('Informacijos koordinatorius')
            ->and($former->used_until->toDateString())->toBe('2020-06-30')
            ->and($this->duty->predecessors()->exists())->toBeFalse();
    });

    test('carries the predecessor exemption across a rename', function (): void {
        $role = Role::factory()->create();
        ResponsibilityGrant::factory()->forWholeInstitution($this->institution)->of($role)->create();
        ResponsibilityExemption::factory()->for($this->oldName, 'duty')->for($role)->create();

        asUser(makeAdminUser($this->tenant))->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]))
            ->assertSessionHasNoErrors();

        expect($this->duty->responsibilityExemptions()->sole()->role_id)->toBe($role->id)
            ->and($this->duty->roles()->whereKey($role->id)->exists())->toBeFalse();
    });

    test('blocks a fold when carrying over an exemption would revoke the successor’s access', function (bool $upcoming): void {
        $role = Role::factory()->create();
        ResponsibilityGrant::factory()->forWholeInstitution($this->institution)->of($role)->create();
        ResponsibilityExemption::factory()->for($this->oldName, 'duty')->for($role)->create();
        holdDuty($this->duty, $this->admin, ($upcoming ? today()->addWeek() : today()->subWeek())->toDateString());
        $reason = __('dutiables.fold.exemption_removes_access');

        asUserWithInertia($this->admin)->get(route('duties.show', $this->duty))
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps('dutyPanels', fn (Assert $reload) => $reload
                ->where('lineage.events.0.duties.0.can_fold', true)
                ->where('lineage.events.0.duties.0.fold_blocked_reason', $reason)));

        asUser($this->admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]))
            ->assertSessionHasErrors(['succession' => $reason]);
        $this->assertModelExists($this->oldName);
        expect($this->duty->roles()->whereKey($role->id)->exists())->toBeTrue()
            ->and($this->duty->responsibilityExemptions()->exists())->toBeFalse();
    })->with(['current' => false, 'upcoming' => true]);

    test('keeps the old duty\'s change history on the duty', function (): void {
        activity()->performedOn($this->oldName)->event('updated')->log('updated');

        asUser($this->admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]));

        expect(Activity::forSubject($this->duty)->where('event', 'updated')->exists())->toBeTrue()
            ->and(Activity::query()->where('subject_type', 'duty')->where('subject_id', $this->oldName->id)->pluck('event')->all())->toBe(['deleted']);
    });

    test('is offered on a one-to-one link', function (): void {
        asUserWithInertia($this->admin)->get(route('duties.show', $this->duty))
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps('dutyPanels', fn (Assert $reload) => $reload
                ->where('lineage.events.0.duties.0.can_fold', true)
                ->where('lineage.events.0.duties.0.fold_blocked_reason', null)));
    });

    test('blocks a coordinator when folding would move a role to the successor', function (): void {
        $role = Role::factory()->create();
        $role->givePermissionTo(Permission::findOrCreate('roles.update.*', 'web'));
        $this->oldName->assignRole($role);
        holdDuty($this->duty, $this->admin, now()->subMonth()->toDateString());
        $reason = __('dutiables.fold.access_changed');

        asUserWithInertia($this->admin)->get(route('duties.show', $this->duty))
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps('dutyPanels', fn (Assert $reload) => $reload
                ->where('lineage.events.0.kind', 'took_over')
                ->where('lineage.events.0.duties.0.can_fold', true)
                ->where('lineage.events.0.duties.0.fold_blocked_reason', $reason)));

        asUser($this->admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]))
            ->assertSessionHasErrors(['succession' => $reason]);

        $link = DutySuccession::query()->findOrFail($this->linkId);
        expect(fn () => FoldPredecessorIntoRename::execute($link, $this->admin))->toThrow(ValidationException::class, $reason)
            ->and($this->duty->roles()->whereKey($role->id)->exists())->toBeFalse()
            ->and($this->duty->formerNames()->exists())->toBeFalse()
            ->and($this->term->fresh()->duty_id)->toBe($this->oldName->id);
        $this->assertModelExists($link);
    });

    test('the same role with a different grant scope still blocks a fold', function (): void {
        $grant = ResponsibilityGrant::factory()->forDuty($this->oldName)->forOwnTenant()->create();
        $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
        ResponsibilityGrant::factory()->of($grant->role)->forDuty($this->duty)->forTenant($otherTenant)->create();

        asUser($this->admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]))
            ->assertSessionHasErrors('succession');

        expect($grant->fresh()->grantee_id)->toBe($this->oldName->id);
    });

    test('waits until an archived predecessor is unarchived', function (): void {
        $this->oldName->forceFill(['archived_at' => now()])->save();

        asUserWithInertia($this->admin)->get(route('duties.show', $this->duty))
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps('dutyPanels', fn (Assert $reload) => $reload
                ->where('lineage.events.0.duties.0.can_fold', false)));
        asUser($this->admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]));

        expect($this->oldName->fresh())->not->toBeNull()
            ->and($this->term->fresh()->duty_id)->toBe($this->oldName->id);
    });

    test('a scheduled predecessor holder cannot gain a role from the successor', function (): void {
        $term = holdDuty($this->oldName, User::factory()->create(), now()->addMonth()->toDateString());
        $role = Role::factory()->create();
        $role->givePermissionTo(Permission::findOrCreate('news.update.padalinys', 'web'));
        $this->duty->assignRole($role);

        asUser($this->admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]))
            ->assertSessionHasErrors('succession');

        expect($term->fresh()->duty_id)->toBe($this->oldName->id);
    });

    test('a looser limit for another padalinys on the old duty blocks a coordinator', function (?int $oldQuota, bool $blocked): void {
        $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
        $this->oldName->assignableTenants()->attach($otherTenant->id, ['quota' => $oldQuota]);
        $this->duty->assignableTenants()->attach($otherTenant->id, ['quota' => 2]);

        $response = asUser($this->admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]));

        $blocked ? $response->assertSessionHasErrors('succession') : $response->assertSessionHasNoErrors();
        expect($this->duty->assignableTenants()->sole()->pivot->quota)->toBe(2);
    })->with(['higher' => [5, true], 'unlimited' => [null, true], 'lower' => [1, false]]);

    test('a duty type the coordinator may not attach blocks a fold', function (): void {
        $type = DutyType::factory()->create();
        $this->oldName->types()->attach($type);

        asUser($this->admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]))
            ->assertSessionHasErrors('succession');

        expect($this->duty->types()->whereKey($type->id)->exists())->toBeFalse();
    });

    test('a coordinator can fold when both duties hold the same global role', function (): void {
        $role = Role::factory()->create();
        $role->givePermissionTo(Permission::findOrCreate('news.update.*', 'web'));
        $this->oldName->assignRole($role);
        $this->duty->assignRole($role);

        asUser($this->admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]))
            ->assertSessionHasNoErrors();

        expect($this->term->fresh()->duty_id)->toBe($this->duty->id);
    });

    test('a super admin can fold a predecessor that grants a role', function (): void {
        $role = Role::factory()->create();
        $role->givePermissionTo(Permission::findOrCreate('roles.update.*', 'web'));
        $this->oldName->assignRole($role);
        $admin = makeAdminUser($this->tenant);

        asUserWithInertia($admin)->get(route('duties.show', $this->duty))
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps('dutyPanels', fn (Assert $reload) => $reload
                ->where('lineage.events.0.duties.0.can_fold', true)
                ->where('lineage.events.0.duties.0.fold_blocked_reason', null)));

        asUser($admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]))
            ->assertSessionHasNoErrors();

        expect($this->duty->roles()->whereKey($role->id)->exists())->toBeTrue();
        $this->assertModelMissing($this->oldName);
    });

    test('is refused when the predecessor also went to another duty that day', function (): void {
        linkPredecessor(Duty::factory()->for($this->institution)->create(), $this->oldName, '2020-07-01');

        asUser($this->admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]))
            ->assertSessionHasErrors('succession');

        expect(Duty::query()->find($this->oldName->id))->not->toBeNull();
    });

    test('is refused across institutions', function (): void {
        $this->oldName->update(['institution_id' => Institution::factory()->for($this->tenant)->create()->id]);

        asUser($this->admin)->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]))
            ->assertSessionHasErrors('succession');
    });

    test('needs the right to edit the duty', function (): void {
        asUser(makeUser($this->tenant))->post(route('duties.predecessors.foldRename', [$this->duty, $this->linkId]))
            ->assertForbidden();

        expect(Duty::query()->find($this->oldName->id))->not->toBeNull();
    });
});

describe('history filter', function (): void {
    test('lists renamed, linked or either', function (): void {
        $renamed = $this->duty;
        DutyName::factory()->for($renamed)->create();
        $linkedFrom = Duty::factory()->for($this->institution)->create();
        $linkedTo = Duty::factory()->for($this->institution)->create();
        linkPredecessor($linkedTo, $linkedFrom, '2020-07-01');
        $plain = Duty::factory()->for($this->institution)->create();

        $ids = fn (string $history) => collect(asUser($this->admin)
            ->getJson(route('api.v1.admin.duties.index', ['filters' => json_encode(['history' => $history]), 'per_page' => 100]))
            ->assertOk()->json('data.items'))->pluck('id');

        expect($ids('renamed'))->toContain($renamed->id)->not->toContain($linkedFrom->id)
            ->and($ids('linked'))->toContain($linkedFrom->id, $linkedTo->id)->not->toContain($renamed->id)
            ->and($ids('any'))->toContain($renamed->id, $linkedFrom->id, $linkedTo->id)->not->toContain($plain->id);
    });
});

test('an upcoming term blocks archiving a duty', function (): void {
    $row = holdDuty($this->duty, User::factory()->create(), today()->addDay()->toDateString());

    asUser($this->admin)->patch(route('duties.archive', $this->duty))->assertSessionHasErrors('archived_at');

    expect($this->duty->fresh()->is_active)->toBeTrue()
        ->and($row->fresh()->end_date)->toBeNull();
});
