<?php

use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Goal;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\ResponsibilityExemption;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();

    $role = Role::firstOrCreate(['name' => ResponsibilitySeeder::UNIT_COMMUNICATION, 'guard_name' => 'web']);
    $role->givePermissionTo([
        'duties.read.padalinys',
        'duties.create.padalinys',
        'duties.update.padalinys',
        'duties.delete.padalinys',
    ]);

    $this->dutyManager = makeUser($this->tenant);
    $this->dutyManagerDuty = $this->dutyManager->duties()->first();
    $this->dutyManagerDuty->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);

    $this->institution = $this->dutyManagerDuty->institution;
    $this->admin = makeAdminUser($this->tenant);

    $this->target = Duty::factory()->create([
        'name' => ['lt' => 'Komunikacijos koordinatorius', 'en' => 'Communications Coordinator'],
        'institution_id' => $this->institution->id,
    ]);
    $this->source = Duty::factory()->create([
        'name' => ['lt' => 'Komunikacijos koordinatorė', 'en' => 'Communications Coordinator (f)'],
        'institution_id' => $this->institution->id,
    ]);
});

describe('unauthorized access', function (): void {
    test('cannot merge without duties permissions', function (): void {
        $outsider = makeUser($this->tenant);

        $response = asUser($outsider)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ]);

        expect($response->status())->toBe(403)
            ->and($this->source->fresh())->not->toBeNull();
    });

    test('a coordinator who may edit and delete both duties still cannot merge them', function (): void {
        asUser($this->dutyManager)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ])->assertForbidden();

        expect($this->source->fresh())->not->toBeNull()
            ->and($this->dutyManager->can('merge', Duty::class))->toBeFalse()
            ->and($this->admin->can('merge', Duty::class))->toBeTrue();
    });
});

describe('merging assignments', function (): void {
    test('rejects duplicate source duty ids without deleting the source', function (): void {
        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id, $this->source->id],
        ])->assertSessionHasErrors('source_duty_ids.1');

        expect($this->source->fresh())->not->toBeNull();
    });

    test('moves dutiables onto the kept duty and permanently deletes the source', function (): void {
        Dutiable::factory()->forDuty($this->source)->ended()->create();
        Dutiable::factory()->forDuty($this->source)->active()->create();

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ])->assertRedirect(route('duties.edit', $this->target));

        expect(Dutiable::where('duty_id', $this->source->id)->count())->toBe(0)
            ->and(Dutiable::where('duty_id', $this->target->id)->count())->toBe(2)
            ->and(Duty::withTrashed()->find($this->source->id))->toBeNull();
    });

    test('collapses overlapping assignments for the same person into one, backfilling missing fields', function (): void {
        $person = User::factory()->create();

        $existingProgram = StudyProgram::factory()->for($this->tenant)->create();
        Dutiable::factory()->forDuty($this->target)->forUser($person)->create([
            'start_date' => '2024-01-01',
            'end_date' => null, // still current
            'study_program_ids' => [$existingProgram->id],
            'study_degrees' => ['BA'],
        ]);

        $studyProgram = StudyProgram::factory()->for($this->tenant)->create();
        Dutiable::factory()->forDuty($this->source)->forUser($person)->create([
            'start_date' => '2024-06-01',
            'end_date' => '2024-12-01',
            'study_program_ids' => [$studyProgram->id, $existingProgram->id],
            'study_degrees' => ['MA'],
        ]);

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ]);

        $rows = Dutiable::where('duty_id', $this->target->id)->where('dutiable_id', $person->id)->get();

        expect($rows)->toHaveCount(1);
        $survivor = $rows->first();
        expect($survivor->start_date->toDateString())->toBe('2024-01-01')
            // The target's row was open-ended, which already covers everything after it started —
            // that stays true regardless of what the (now redundant) source row's end date was.
            ->and($survivor->end_date)->toBeNull()
            ->and($survivor->studyPrograms->modelKeys())->toBe([$existingProgram->id, $studyProgram->id])
            ->and($survivor->studyDegreeValues())->toBe(['BA', 'MA']);
    });

    test('collapsing overlapping terms during a duty merge preserves comment duty attribution', function (): void {
        $person = User::factory()->create();
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();

        $keptTerm = Dutiable::factory()->forDuty($this->target)->forUser($person)->create([
            'start_date' => '2024-01-01',
            'end_date' => null,
        ]);
        $losingTerm = Dutiable::factory()->forDuty($this->source)->forUser($person)->create([
            'start_date' => '2024-06-01',
            'end_date' => '2024-12-01',
        ]);
        $comment = Comment::factory()->create([
            'commentable_type' => 'meeting',
            'commentable_id' => $meeting->id,
            'user_id' => $person->id,
            'author_dutiable_id' => $losingTerm->id,
        ]);

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ])->assertSessionHasNoErrors();

        $fresh = $comment->fresh()->load('authorDutiable.duty.institution.tenant');
        $serialized = new CommentResource($fresh)->toArray(request());

        expect($fresh->author_dutiable_id)->toBe($keptTerm->id)
            ->and($serialized['author_duty'])->not->toBeNull()
            ->and($serialized['author_duty']['dutiable_id'])->toBe($keptTerm->id);
    });

    test('does not collapse two genuinely separate stints for the same person', function (): void {
        $person = User::factory()->create();

        Dutiable::factory()->forDuty($this->target)->forUser($person)->create([
            'start_date' => '2020-01-01',
            'end_date' => '2020-12-31',
        ]);
        Dutiable::factory()->forDuty($this->source)->forUser($person)->create([
            'start_date' => '2023-01-01',
            'end_date' => '2023-12-31',
        ]);

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ]);

        expect(Dutiable::where('duty_id', $this->target->id)->where('dutiable_id', $person->id)->count())->toBe(2);
    });
});

describe('merging related pivots', function (): void {
    test('moves duty_tenant quotas, preferring the more permissive (null) quota', function (): void {
        $otherTenant = Tenant::factory()->create(['type' => 'padalinys']);

        DB::table('duty_tenant')->insert([
            ['duty_id' => $this->target->id, 'tenant_id' => $otherTenant->id, 'quota' => 3, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('duty_tenant')->insert([
            ['duty_id' => $this->source->id, 'tenant_id' => $otherTenant->id, 'quota' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ]);

        $rows = DB::table('duty_tenant')->where('duty_id', $this->target->id)->where('tenant_id', $otherTenant->id)->get();

        expect($rows)->toHaveCount(1)
            ->and($rows->first()->quota)->toBeNull()
            ->and(DB::table('duty_tenant')->where('duty_id', $this->source->id)->count())->toBe(0);
    });

    test('drops an ex-officio link that would become self-referencing after the merge', function (): void {
        $third = Duty::factory()->create(['institution_id' => $this->institution->id]);

        // target holds ex-officio over source (would become target -> target)
        DB::table('ex_officio_duties')->insert([
            'source_duty_id' => $this->target->id,
            'target_duty_id' => $this->source->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        // source separately holds ex-officio over an unrelated third duty
        DB::table('ex_officio_duties')->insert([
            'source_duty_id' => $this->source->id,
            'target_duty_id' => $third->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ]);

        expect(DB::table('ex_officio_duties')->where('source_duty_id', $this->target->id)->where('target_duty_id', $this->target->id)->exists())->toBeFalse()
            ->and(DB::table('ex_officio_duties')->where('source_duty_id', $this->target->id)->where('target_duty_id', $third->id)->exists())->toBeTrue();
    });

    test('moves types onto the kept duty without duplicating a type both already share', function (): void {
        $shared = DutyType::factory()->create([]);
        $onlyOnSource = DutyType::factory()->create([]);

        $this->target->types()->attach($shared->id);
        $this->source->types()->attach([$shared->id, $onlyOnSource->id]);

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ]);

        $keptTypeIds = $this->target->fresh()->types()->pluck('duty_types.id')->all();

        expect($keptTypeIds)->toContain($shared->id, $onlyOnSource->id)
            ->and(DB::table('duty_duty_type')->where('duty_id', $this->source->id)->count())->toBe(0);
    });

    test('moves admin roles onto the kept duty without duplicating a shared unscoped grant', function (): void {
        $sharedRole = Role::firstOrCreate(['name' => ResponsibilitySeeder::REPRESENTATION, 'guard_name' => 'web']);
        $extraRole = Role::firstOrCreate(['name' => ResponsibilitySeeder::RESERVATIONS, 'guard_name' => 'web']);
        $this->target->assignRole($sharedRole);
        $this->source->assignRole([$sharedRole, $extraRole]);

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ]);

        expect($this->target->fresh()->hasRole($extraRole))->toBeTrue()
            ->and($this->target->responsibilityGrants()->where('role_id', $sharedRole->id)->count())->toBe(1);
    });
});

describe('merging what the duty owns', function (): void {
    test('moves responsibilities, dropping one the kept duty already has', function (): void {
        $otherTenant = Tenant::factory()->create(['type' => 'padalinys']);
        ResponsibilityGrant::factory()->forDuty($this->target)->forTenant($this->tenant)->create();
        ResponsibilityGrant::factory()->forDuty($this->source)->forTenant($this->tenant)->create();
        ResponsibilityGrant::factory()->forDuty($this->source)->forTenant($otherTenant)->create();

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ])->assertSessionHasNoErrors();

        expect($this->target->responsibilityGrants()->pluck('scope_id')->sort()->values()->all())
            ->toBe(collect([(string) $this->tenant->id, (string) $otherTenant->id])->sort()->values()->all());
    });

    test('keeps the union of exemptions across a duty merge', function (): void {
        [$shared, $keptOnly, $sourceOnly] = Role::factory()->count(3)->create()->all();
        foreach ([$shared, $keptOnly, $sourceOnly] as $role) {
            ResponsibilityGrant::factory()->forWholeInstitution($this->institution)->of($role)->create();
        }
        foreach ([$shared, $keptOnly] as $role) {
            ResponsibilityExemption::factory()->for($this->target, 'duty')->for($role)->create();
        }
        foreach ([$shared, $sourceOnly] as $role) {
            ResponsibilityExemption::factory()->for($this->source, 'duty')->for($role)->create();
        }

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ])->assertSessionHasNoErrors();

        expect($this->target->responsibilityExemptions()->pluck('role_id')->all())
            ->toEqualCanonicalizing([$shared->id, $keptOnly->id, $sourceOnly->id])
            ->and($this->target->roles()->exists())->toBeFalse();
    });

    test('rejects a merge when a direct grant would bypass either duty’s exemption', function (bool $exemptKept): void {
        $role = Role::factory()->create();
        $exempt = $exemptKept ? $this->target : $this->source;
        $direct = $exemptKept ? $this->source : $this->target;
        ResponsibilityExemption::factory()->for($exempt, 'duty')->for($role)->create();
        ResponsibilityGrant::factory()->forDuty($direct)->of($role)->create();

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ])->assertSessionHasErrors('source_duty_ids');

        expect($exempt->roles()->whereKey($role->id)->exists())->toBeFalse();
        $this->assertModelExists($this->source);
    })->with([true, false]);

    test('moves goals, comments and direct permissions onto the kept duty', function (): void {
        $goal = Goal::factory()->create(['responsible_duty_id' => $this->source->id]);
        $comment = Comment::factory()->create(['commentable_type' => 'duty', 'commentable_id' => $this->source->id]);
        $this->source->givePermissionTo('duties.read.padalinys');

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ])->assertSessionHasNoErrors();

        expect($goal->fresh()->responsible_duty_id)->toBe($this->target->id)
            ->and($comment->fresh()->commentable_id)->toBe($this->target->id)
            ->and($this->target->fresh()->hasDirectPermission('duties.read.padalinys'))->toBeTrue();
    });

    test('folds a self-referencing seat, preserves its history and attribution, and lets the manual term end access', function (string $direction): void {
        $this->travelTo(now()->setDate(2026, 10, 30)->startOfDay());
        $person = User::factory()->create();
        $grantingDuty = $direction === 'from kept' ? $this->target : $this->source;
        $seatDuty = match ($direction) {
            'from kept' => $this->source,
            'to kept' => $this->target,
            default => Duty::factory()->for($this->institution)->create(),
        };
        $grantingDuty->exOfficioTargetDuties()->attach($seatDuty);
        $term = Dutiable::factory()->forDuty($grantingDuty)->forUser($person)->create([
            'start_date' => '2026-03-01', 'end_date' => null, 'additional_email' => null,
        ]);
        $seat = $term->derivedDutiables()->sole();
        $seat->update(['start_date' => '2026-01-01', 'additional_email' => 'seat@example.com']);
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();
        $comment = Comment::factory()->create([
            'commentable_type' => 'meeting', 'commentable_id' => $meeting->id,
            'user_id' => $person->id, 'author_dutiable_id' => $seat->id,
        ]);

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => $direction === 'between sources' ? [$this->source->id, $seatDuty->id] : [$this->source->id],
        ])->assertSessionHasNoErrors();

        $this->assertModelMissing($seat);
        expect($this->target->exOfficioTargetDuties()->exists())->toBeFalse()
            ->and($term->fresh()->additional_email)->toBe('seat@example.com')
            ->and($comment->fresh()->author_dutiable_id)->toBe($term->id)
            ->and($comment->fresh()->authorDutiable->duty_id)->toBe($this->target->id);
        $history = $person->dutiables()->where('duty_id', $this->target->id)->whereKeyNot($term->id)->sole();
        expect($history->via_dutiable_id)->toBeNull()
            ->and($history->assignment_origin)->toBe('manual')
            ->and($history->start_date->toDateString())->toBe('2026-01-01')
            ->and($history->end_date->toDateString())->toBe('2026-02-28')
            ->and($history->additional_email)->toBe('seat@example.com')
            ->and($person->current_or_upcoming_duties()->whereKey($this->target->id)->exists())->toBeTrue();
        DB::transaction(fn () => app(DutyAssignmentService::class)->endTerms(Dutiable::whereKey($term->id)));
        expect($person->current_or_upcoming_duties()->whereKey($this->target->id)->exists())->toBeFalse();
    })->with(['from kept', 'to kept', 'between sources']);

    test('a merge keeps cross-tenant seat history separate and preserves institution-closed seats', function (): void {
        $this->travelTo(now()->setDate(2026, 10, 30)->startOfDay());
        $person = User::factory()->create();
        $this->source->exOfficioTargetDuties()->attach($this->target);
        $this->target->assignableTenants()->attach($this->tenant);
        $term = Dutiable::factory()->forDuty($this->source)->forUser($person)->create([
            'start_date' => '2026-03-01', 'end_date' => null,
        ]);
        $seat = $term->derivedDutiables()->sole();
        $closed = Dutiable::factory()->forDuty($this->target)->forUser($person)->create([
            'via_dutiable_id' => $term->id, 'start_date' => '2026-01-01', 'end_date' => '2026-02-28',
        ]);
        $closed->forceFill(['ended_by_institution_deactivation' => true])->save();
        $closedBefore = $closed->fresh()->getAttributes();

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ])->assertSessionHasNoErrors();

        $seat->refresh();
        expect($seat->tenant_id)->toBe($this->tenant->id)
            ->and($seat->assignment_origin)->toBe('manual')
            ->and($seat->via_dutiable_id)->toBeNull()
            ->and($seat->end_date->toDateString())->toBe('2026-10-29')
            ->and($closed->fresh()->getAttributes())->toBe($closedBefore);
    });

    test('keeps an ex-officio seat apart from the manual seat it overlaps', function (): void {
        $person = User::factory()->create();
        $sourceSeat = Dutiable::factory()->forDuty(Duty::factory()->create(['institution_id' => $this->institution->id]))->forUser($person)->create([
            'start_date' => '2024-01-01',
            'end_date' => null,
        ]);
        Dutiable::factory()->forDuty($this->target)->forUser($person)->create(['start_date' => '2024-01-01', 'end_date' => null]);
        Dutiable::factory()->forDuty($this->source)->forUser($person)->create([
            'start_date' => '2024-03-01',
            'end_date' => null,
            'via_dutiable_id' => $sourceSeat->id,
        ]);

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ])->assertSessionHasNoErrors();

        expect(Dutiable::where('duty_id', $this->target->id)->where('dutiable_id', $person->id)->pluck('via_dutiable_id')->all())
            ->toEqualCanonicalizing([null, $sourceSeat->id]);
    });

    test('keeps the folded seat photo on the source and both historical remainders', function (): void {
        $person = User::factory()->create();
        $term = Dutiable::factory()->forDuty($this->target)->forUser($person)->create([
            'start_date' => '2024-02-01', 'end_date' => '2024-02-29',
            'additional_photo' => null, 'additional_photo_focal_point' => null,
        ]);
        $this->target->exOfficioTargetDuties()->attach($this->source);
        $seat = Dutiable::factory()->forDuty($this->source)->forUser($person)->create([
            'via_dutiable_id' => $term->id, 'start_date' => '2024-01-01', 'end_date' => '2024-03-31',
            'additional_photo' => '/uploads/seat.png', 'additional_photo_focal_point' => '40% 60%',
        ]);
        $photo = $person->media()->create([
            'collection_name' => User::PHOTOS, 'name' => 'Seat photo', 'file_name' => 'seat.png', 'mime_type' => 'image/png',
            'disk' => 'spatieMediaLibrary', 'conversions_disk' => 'spatieMediaLibrary', 'size' => 8,
            'manipulations' => [], 'custom_properties' => ['focal_point' => '40% 60%'],
            'generated_conversions' => [], 'responsive_images' => [],
        ]);

        $seat->forceFill(['photo_media_id' => $photo->id, 'curator_lead_photo_media_id' => $photo->id])->save();

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id, 'source_duty_ids' => [$this->source->id],
        ])->assertSessionHasNoErrors();

        $history = $person->dutiables()->whereKeyNot($term->id)->orderBy('start_date')->get();
        expect($photo->fresh()->model_id)->toBe($person->id)
            ->and($term->fresh()->photo_media_id)->toBe($photo->id)
            ->and($term->fresh()->curator_lead_photo_media_id)->toBe($photo->id)
            ->and($term->fresh()->additional_photo_focal_point)->toBe('40% 60%')
            ->and($history)->toHaveCount(2)
            ->and($history->pluck('photo_media_id')->all())->toBe([$photo->id, $photo->id])
            ->and($history->pluck('curator_lead_photo_media_id')->all())->toBe([$photo->id, $photo->id])
            ->and($history->pluck('additional_photo_focal_point')->all())->toBe(['40% 60%', '40% 60%']);
    });

    test('copies details and comment attribution when withdrawing a cross-tenant seat with no past days', function (): void {
        $this->freezeTime();
        $person = User::factory()->create();
        $this->source->exOfficioTargetDuties()->attach($this->target);
        $this->target->assignableTenants()->attach($this->tenant);
        $term = Dutiable::factory()->forDuty($this->source)->forUser($person)->create([
            'start_date' => today()->subMonth(), 'end_date' => null, 'additional_email' => null,
        ]);
        $seat = $term->derivedDutiables()->sole();
        $seat->update(['start_date' => today(), 'additional_email' => 'seat@example.com']);
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();
        $comment = Comment::factory()->create([
            'commentable_type' => 'meeting', 'commentable_id' => $meeting->id,
            'user_id' => $person->id, 'author_dutiable_id' => $seat->id,
        ]);

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id, 'source_duty_ids' => [$this->source->id],
        ])->assertSessionHasNoErrors();

        $this->assertModelMissing($seat);
        expect($comment->fresh()->author_dutiable_id)->toBe($term->id)
            ->and($term->fresh()->additional_email)->toBe('seat@example.com');
    });
});

describe('after merging', function (): void {
    test('records the merge, with its actor, on the kept duty', function (): void {
        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ]);

        $entry = Activity::forSubject($this->target)->where('event', 'duties_merged')->sole();

        expect($entry->causer_id)->toBe($this->admin->id)
            ->and($entry->properties['merged'][0]['id'])->toBe($this->source->id);
    });

    test('clears the cached permissions of people already holding the kept duty', function (): void {
        $holder = User::factory()->create();
        Dutiable::factory()->forDuty($this->target)->forUser($holder)->active()->create();
        Cache::put('index-permissions-'.$holder->id, ['stale'], 3600);
        $this->source->assignRole(Role::firstOrCreate(['name' => ResponsibilitySeeder::RESERVATIONS, 'guard_name' => 'web']));

        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
        ]);

        expect(Cache::has('index-permissions-'.$holder->id))->toBeFalse();
    });

    test('rejects a source id equal to the target', function (): void {
        asUser($this->admin)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->target->id],
        ])->assertSessionHasErrors('source_duty_ids.0');
    });
});

describe('merge link from the duplicate warning', function (): void {
    test('opens the duties list with both duties, the kept one first', function (): void {
        asUserWithInertia($this->admin)->get(route('duties.index', ['merge' => 1, 'source' => $this->source->id, 'target' => $this->target->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('mergePreset.target_id', $this->target->id)
                ->where('mergePreset.duties.0.id', $this->target->id)
                ->where('mergePreset.duties.1.id', $this->source->id));
    });

    test('offers nothing to someone who may not merge', function (): void {
        asUserWithInertia($this->dutyManager)->get(route('duties.index', ['merge' => 1, 'source' => $this->source->id, 'target' => $this->target->id]))
            ->assertInertia(fn (Assert $page) => $page->where('mergePreset', null));
    });
});

describe('from an institution page', function (): void {
    test('returns to the institution after merging', function (): void {
        $page = route('institutions.show', ['institution' => $this->institution, 'tab' => 'duties']);

        asUser($this->admin)->from($page)->post(route('duties.mergeDuties'), [
            'target_duty_id' => $this->target->id,
            'source_duty_ids' => [$this->source->id],
            'stay' => true,
        ])->assertRedirect($page)->assertSessionHas('success');

        expect($this->source->fresh())->toBeNull();
    });

    test('is offered only to whoever may merge, and not in an archived institution', function (): void {
        $show = fn ($user) => asUserWithInertia($user)->get(route('institutions.show', $this->institution));

        $show($this->dutyManager)->assertInertia(fn (Assert $page) => $page->where('can.mergeDuties', false));
        $show($this->admin)->assertInertia(fn (Assert $page) => $page->where('can.mergeDuties', true));

        $this->institution->forceFill(['archived_at' => now()])->saveQuietly();
        $show($this->admin)->assertInertia(fn (Assert $page) => $page->where('can.mergeDuties', false));
    });
});

describe('legacy redirect', function (): void {
    test('get merge redirects to duties index with info flash', function (): void {
        asUser($this->dutyManager)->get(route('duties.merge'))
            ->assertRedirect(route('duties.index'))
            ->assertSessionHas('info');
    });
});

test('repoints nested duties when their base is merged into one of its own children', function (): void {
    $this->target->update(['base_duty_id' => $this->source->id]);
    $survivingChild = Duty::factory()->for($this->institution)->create(['base_duty_id' => $this->source->id]);
    $trashedChild = Duty::factory()->for($this->institution)->create(['base_duty_id' => $this->source->id]);
    $trashedChild->delete();

    asUser($this->admin)->post(route('duties.mergeDuties'), [
        'target_duty_id' => $this->target->id,
        'source_duty_ids' => [$this->source->id],
    ])->assertSessionHasNoErrors();

    expect($this->target->fresh()->base_duty_id)->toBeNull()
        ->and($survivingChild->fresh()->base_duty_id)->toBe($this->target->id)
        ->and(Duty::withTrashed()->findOrFail($trashedChild->id)->base_duty_id)->toBe($this->target->id);
});

test('requires the same base when both merged duties are chosen from another duty', function (): void {
    [$keptBase, $sourceBase] = Duty::factory()->count(2)->for($this->institution)->create()->all();
    $this->target->update(['base_duty_id' => $keptBase->id]);
    $this->source->update(['base_duty_id' => $sourceBase->id]);
    $term = Dutiable::factory()->forDuty($this->source)->ended()->create();
    $payload = ['target_duty_id' => $this->target->id, 'source_duty_ids' => [$this->source->id]];

    asUser($this->admin)->post(route('duties.mergeDuties'), $payload)
        ->assertSessionHasErrors([
            'source_duty_ids' => __('dutiables.nesting.merge_base_conflict', ['field' => __('dutiables.nesting.chosen_from')]),
        ]);

    expect($this->target->fresh()->base_duty_id)->toBe($keptBase->id)
        ->and($this->source->fresh()->base_duty_id)->toBe($sourceBase->id)
        ->and($term->fresh()->duty_id)->toBe($this->source->id);

    $this->target->update(['base_duty_id' => null]);
    asUser($this->admin)->post(route('duties.mergeDuties'), $payload)->assertSessionHasNoErrors();

    expect($this->target->fresh()->base_duty_id)->toBe($sourceBase->id)
        ->and($term->fresh()->duty_id)->toBe($this->target->id);
});
