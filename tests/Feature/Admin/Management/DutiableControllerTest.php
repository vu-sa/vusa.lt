<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\User;
use App\Support\MorphMap;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    $this->regularUser = makeUser($this->tenant);
    $this->dutyManager = makeUser($this->tenant);
    $this->dutyManagerDuty = $this->dutyManager->duties()->first();
    $this->dutyManagerDuty->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);

    $this->dutiable = Dutiable::factory()->create([
        'duty_id' => $this->dutyManagerDuty->id,
        'dutiable_id' => $this->regularUser->id,
        'dutiable_type' => MorphMap::alias(User::class),
        'start_date' => today()->subDay(),
        'end_date' => null,
        'study_program_ids' => null,
        'additional_photo' => null,
        'additional_photo_focal_point' => null,
        'additional_email' => null,
    ]);
});

test('rejects an array as a duty assignment id field', function (string $field): void {
    $payload = ['duty_id' => $this->dutyManagerDuty->id, 'user_id' => $this->regularUser->id];
    $payload[$field] = [$payload[$field]];

    asUser($this->dutyManager)->postJson(route('dutiables.store'), $payload)->assertForbidden();
})->with(['duty_id', 'user_id']);

test('cannot update dutiable without permission', function (): void {
    $unauthorizedUser = User::factory()->create();
    $plainDuty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
    $dutiableRecord = Dutiable::factory()->create([
        'duty_id' => $plainDuty->id,
        'dutiable_id' => $unauthorizedUser->id,
        'dutiable_type' => MorphMap::alias(User::class),
        'start_date' => now()->subDay(),
        'additional_email' => null,
    ]);

    $response = asUser($unauthorizedUser)->patch(route('dutiables.update', $dutiableRecord), [
        'additional_email' => 'test@example.com',
    ]);

    $dutiableRecord->refresh();
    expect($response->status())->toBe(403)
        ->and($dutiableRecord->additional_email)->toBeNull();
});

test('duty manager can update dutiable additional_email without moving the period', function (bool $includeDuty): void {
    $response = asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
        'additional_email' => 'kontaktas@example.com',
        ...($includeDuty ? ['duty_id' => $this->dutyManagerDuty->id] : []),
    ]);

    $response->assertRedirect();

    $this->dutiable->refresh();
    expect($this->dutiable->additional_email)->toBe('kontaktas@example.com')
        ->and($this->dutiable->duty_id)->toBe($this->dutyManagerDuty->id);
})->with([false, true]);

test('can clear additional_email by sending null', function (): void {
    $this->dutiable->update(['additional_email' => 'existing@example.com']);

    $response = asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
        'additional_email' => null,
    ]);

    $response->assertRedirect();

    $this->dutiable->refresh();
    expect($this->dutiable->additional_email)->toBeNull();
});

test('an unchanged period does not block metadata edits on a legacy term', function (bool $inverted): void {
    $start = today()->subMonth();
    $end = $inverted ? $start->copy()->subDay() : null;
    $this->dutiable->update(['start_date' => $start, 'end_date' => $end]);

    if (! $inverted) {
        Dutiable::factory()->forDuty($this->dutyManagerDuty)->forUser($this->regularUser)
            ->active()->create(['start_date' => $start]);
    }

    $originalDates = $this->dutiable->fresh()->getRawOriginal();

    asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
        'additional_email' => 'metadata@example.com',
        'start_date' => $start->toDateString(),
        'end_date' => $end?->toDateString(),
    ])->assertSessionHasNoErrors();

    $term = $this->dutiable->refresh();
    expect($term->additional_email)->toBe('metadata@example.com')
        ->and($term->getRawOriginal('start_date'))->toBe($originalDates['start_date'])
        ->and($term->getRawOriginal('end_date'))->toBe($originalDates['end_date']);
})->with(['overlapping dates' => false, 'inverted dates' => true]);

test('updating term dates does not require an additional email', function (): void {
    $response = asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
        'start_date' => now()->format('Y-m-d'),
    ]);

    $response->assertRedirect()->assertSessionHasNoErrors();

    $this->dutiable->refresh();
    expect($this->dutiable->additional_email)->toBeNull()
        ->and($this->dutiable->start_date->toDateString())->toBe(today()->toDateString());
});

describe('study program', function (): void {
    test('updates ordered programmes and degrees and distinguishes omission from clearing', function (): void {
        $programmes = StudyProgram::factory()->forTenant($this->tenant)->count(2)->create()->modelKeys();
        $url = route('dutiables.update', $this->dutiable);

        asUser($this->dutyManager)->patch($url, [
            'study_program_ids' => $programmes,
            'study_degrees' => ['BA', 'MA'],
        ])->assertSessionHasNoErrors();
        asUser($this->dutyManager)->patch($url, ['additional_email' => 'metadata@example.com'])
            ->assertSessionHasNoErrors();

        expect($this->dutiable->fresh()->studyPrograms->modelKeys())->toBe($programmes)
            ->and($this->dutiable->fresh()->studyDegreeValues())->toBe(['BA', 'MA']);

        asUser($this->dutyManager)->patch($url, ['study_program_ids' => null, 'study_degrees' => []])
            ->assertSessionHasNoErrors();

        expect($this->dutiable->fresh()->studyPrograms->modelKeys())->toBe([])
            ->and($this->dutiable->fresh()->studyDegreeValues())->toBe([]);
    });

    test('rejects a study program id that does not exist', function (): void {
        asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
            'study_program_ids' => [(string) Str::ulid()],
        ])->assertSessionHasErrors('study_program_ids.0');
    });

    test('duty manager can note which group inside the programme the seat covers', function (): void {
        asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
            'study_program_note' => ['lt' => '1 grupė', 'en' => 'Group 1'],
        ])->assertRedirect();

        expect($this->dutiable->refresh()->getTranslation('study_program_note', 'lt'))->toBe('1 grupė')
            ->and($this->dutiable->getTranslation('study_program_note', 'en'))->toBe('Group 1');
    });

    test('the group note is a label, not a paragraph', function (): void {
        asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
            'study_program_note' => ['lt' => str_repeat('a', 101)],
        ])->assertSessionHasErrors('study_program_note.lt');
    });

    test('the duty record offers the duty tenant study programs plus an already-selected cross-tenant one', function (): void {
        $ownTenantProgram = StudyProgram::factory()->forTenant($this->tenant)->create();
        $otherTenant = Tenant::factory()->create(['type' => 'padalinys']);
        $otherTenantProgram = StudyProgram::factory()->forTenant($otherTenant)->create();

        $this->dutiable->update(['study_program_ids' => [$otherTenantProgram->id]]);

        asUserWithInertia($this->dutyManager)->get(route('duties.show', $this->dutiable->duty_id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/People/ShowDuty')
                ->loadDeferredProps('dutyPanels', fn ($panels) => $panels
                    ->where('studyPrograms', function ($studyPrograms) use ($ownTenantProgram, $otherTenantProgram) {
                        $ids = collect($studyPrograms)->pluck('id')->all();

                        return in_array($ownTenantProgram->id, $ids, true)
                            && in_array($otherTenantProgram->id, $ids, true);
                    })));
    });

    test('the duty record leaves out another tenant study program that is not already selected', function (): void {
        $otherTenant = Tenant::factory()->create(['type' => 'padalinys']);
        $otherTenantProgram = StudyProgram::factory()->forTenant($otherTenant)->create();

        asUserWithInertia($this->dutyManager)->get(route('duties.show', $this->dutiable->duty_id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->loadDeferredProps('dutyPanels', fn ($panels) => $panels
                    ->where('studyPrograms', fn ($studyPrograms) => ! collect($studyPrograms)->pluck('id')->contains($otherTenantProgram->id))));
    });

    test('the standalone edit page redirects to the term on its duty record', function (): void {
        asUser($this->dutyManager)->get(route('dutiables.edit', $this->dutiable))
            ->assertRedirect(route('duties.show', ['duty' => $this->dutiable->duty_id, 'dutiable' => $this->dutiable->id]));
    });

    test('a user who cannot manage the term is refused the edit redirect', function (): void {
        asUser(makeUser($this->tenant))->get(route('dutiables.edit', $this->dutiable))->assertForbidden();
    });
});

describe('other assignment fields', function (): void {
    test('duty manager can set a per-assignment description', function (): void {
        asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
            'description' => ['lt' => '<p>Atsakingas už komunikaciją</p>', 'en' => ''],
        ])->assertRedirect();

        $this->dutiable->refresh();

        expect($this->dutiable)->toHaveTranslation('description', 'lt')
            ->and($this->dutiable->getTranslation('description', 'lt'))->toContain('Atsakingas už komunikaciją');
    });

    test('duty manager can set the assignment photo from an upload they staged', function (): void {
        Storage::fake('spatieMediaLibrary');
        $staged = stageImage($this->dutyManager);

        asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
            'photo_media' => ['id' => $staged->id],
        ])->assertRedirect();

        $this->dutiable->refresh();

        expect($this->dutiable->loadMissing('photoMedia')->photoMedia->id)->toBe($staged->id)
            ->and($this->dutiable->additional_photo)->toContain("/{$staged->id}-");
    });

    test('keeping the photo without its id only updates the focal point', function (): void {
        Storage::fake('spatieMediaLibrary');
        $staged = stageImage($this->dutyManager);
        asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), ['photo_media' => ['id' => $staged->id]]);

        asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
            'photo_media' => ['id' => null, 'focal_point' => '40% 10%'],
        ])->assertRedirect();

        $this->dutiable->refresh();

        expect($this->dutiable->loadMissing('photoMedia')->photoMedia->id)->toBe($staged->id)
            ->and($this->dutiable->additional_photo_focal_point)->toBe('40% 10%');
    });

    test('duty manager can toggle use_original_duty_name', function (): void {
        // The factory rolls this flag (20% true), so pin the starting state —
        // otherwise the pre-condition below fails on roughly one run in five.
        $this->dutiable->update(['use_original_duty_name' => false]);

        expect($this->dutiable->use_original_duty_name)->toBeFalse();

        asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
            'use_original_duty_name' => true,
        ])->assertRedirect();

        expect($this->dutiable->refresh()->use_original_duty_name)->toBeTrue();
    });

    test('start_date and end_date are validated as real dates', function (): void {
        asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
            'start_date' => '2024-06-01',
            'end_date' => '2024-01-01', // before start_date
        ])->assertSessionHasErrors('end_date');
    });
});

describe('store (Priskirti sheet)', function (): void {
    beforeEach(function (): void {
        $this->newMember = makeUser($this->tenant);
    });

    test('duty manager assigns a member with programmes, levels and a translatable description', function (): void {
        $programmes = StudyProgram::factory()->forTenant($this->tenant)->count(2)->create()->modelKeys();

        asUser($this->dutyManager)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'user_id' => $this->newMember->id,
            'start_date' => '2026-09-01',
            'study_program_ids' => $programmes,
            'study_degrees' => ['MA'],
            'additional_email' => 'seat@example.com',
            'description' => ['lt' => '<p>Pastaba</p>', 'en' => '<p>Note</p>'],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $created = Dutiable::query()
            ->where('duty_id', $this->dutyManagerDuty->id)
            ->where('dutiable_id', $this->newMember->id)
            ->sole();

        expect($created->start_date->toDateString())->toBe('2026-09-01')
            ->and($created->end_date)->toBeNull()
            ->and($created->tenant_id)->toBeNull()
            ->and($created->studyPrograms->modelKeys())->toBe($programmes)
            ->and($created->studyDegreeValues())->toBe(['MA'])
            ->and($created->additional_email)->toBe('seat@example.com')
            ->and($created->getTranslation('description', 'en'))->toBe('<p>Note</p>');
    });

    test('defaults the start date to today', function (): void {
        asUser($this->dutyManager)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'user_id' => $this->newMember->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $created = Dutiable::query()->where('dutiable_id', $this->newMember->id)
            ->where('duty_id', $this->dutyManagerDuty->id)->sole();

        expect($created->start_date->toDateString())->toBe(now()->toDateString());
    });

    test('rejects a plain-string description', function (): void {
        asUser($this->dutyManager)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'user_id' => $this->newMember->id,
            'description' => 'Pastaba',
        ])->assertSessionHasErrors('description');
    });

    test('sanitizes the public description on write', function (): void {
        asUser($this->dutyManager)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'user_id' => $this->newMember->id,
            'description' => ['lt' => '<p>Sveiki</p><script>alert(1)</script>'],
        ])->assertSessionHasNoErrors();

        $created = Dutiable::query()->where('dutiable_id', $this->newMember->id)
            ->where('duty_id', $this->dutyManagerDuty->id)->sole();

        expect($created->getTranslation('description', 'lt'))->not->toContain('<script');
    });

    test('rejects a member who already holds the duty during that period', function (): void {
        $this->dutiable->update(['end_date' => null]);

        asUser($this->dutyManager)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'user_id' => $this->regularUser->id,
        ])->assertSessionHasErrors('user_id');

        expect(Dutiable::query()->where('dutiable_id', $this->regularUser->id)
            ->where('duty_id', $this->dutyManagerDuty->id)->count())->toBe(1);
    });

    test('allows a new term that starts after the previous one ended', function (): void {
        $this->dutiable->update(['start_date' => '2025-01-01', 'end_date' => '2025-06-30']);

        asUser($this->dutyManager)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'user_id' => $this->regularUser->id,
            'start_date' => '2025-07-01',
        ])->assertSessionHasNoErrors();

        expect(Dutiable::query()->where('dutiable_id', $this->regularUser->id)
            ->where('duty_id', $this->dutyManagerDuty->id)->count())->toBe(2);
    });

    test('rejects an end date before the start date but accepts the same day', function (): void {
        asUser($this->dutyManager)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'user_id' => $this->newMember->id,
            'start_date' => '2026-09-10',
            'end_date' => '2026-09-01',
        ])->assertSessionHasErrors('end_date');

        asUser($this->dutyManager)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'user_id' => $this->newMember->id,
            'start_date' => '2026-09-10',
            'end_date' => '2026-09-10',
        ])->assertSessionHasNoErrors();
    });

    test('a user without duty permissions cannot assign anyone', function (): void {
        $outsider = User::factory()->create();

        asUser($outsider)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'user_id' => $this->newMember->id,
        ])->assertForbidden();

        expect(Dutiable::query()->where('dutiable_id', $this->newMember->id)
            ->where('duty_id', $this->dutyManagerDuty->id)->exists())->toBeFalse();
    });

    test('an unknown duty is forbidden rather than reported as a validation error', function (): void {
        asUser($this->dutyManager)->post(route('dutiables.store'), [
            'duty_id' => (string) Str::ulid(),
            'user_id' => $this->newMember->id,
        ])->assertForbidden();
    });

    test('creates a former member without an email together with their term', function (): void {
        asUser($this->dutyManager)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'new_user' => ['name' => 'Petras Petraitis', 'email' => null],
            'start_date' => '2019-07-01',
            'end_date' => '2020-06-30',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $created = User::query()->where('name', 'Petras Petraitis')->sole();

        expect($created->email)->toBeNull()
            ->and($created->dutiables()->sole()->end_date->toDateString())->toBe('2020-06-30');
    });

    test('creating a member inline needs the right to create members', function (): void {
        $role = Role::firstOrCreate(['name' => 'Tik pareigybės', 'guard_name' => 'web']);
        $role->givePermissionTo(['duties.read.padalinys', 'duties.update.padalinys']);
        $dutiesOnly = makeUser($this->tenant);
        $dutiesOnly->duties()->first()->assignRole($role);

        asUser($dutiesOnly)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'new_user' => ['name' => 'Petras Petraitis'],
        ])->assertForbidden();

        expect(User::query()->where('name', 'Petras Petraitis')->exists())->toBeFalse();
    });

    test('rejects an inline member whose email already belongs to someone', function (): void {
        asUser($this->dutyManager)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'new_user' => ['name' => 'Antras Jonas', 'email' => $this->newMember->email],
        ])->assertSessionHasErrors('new_user.email');
    });

    test('records the assignment in the duty activity log', function (): void {
        asUser($this->dutyManager)->post(route('dutiables.store'), [
            'duty_id' => $this->dutyManagerDuty->id,
            'user_id' => $this->newMember->id,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'subject_id' => $this->dutyManagerDuty->id,
            'event' => 'relation_updated',
        ]);
    });
});

describe('ending a term', function (): void {
    test('a term that started today can end today', function (): void {
        $today = now()->toDateString();
        $this->dutiable->update(['start_date' => $today, 'end_date' => null]);

        asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
            'start_date' => $today,
            'end_date' => $today,
        ])->assertSessionHasNoErrors();

        expect($this->dutiable->refresh()->end_date->toDateString())->toBe($today);
    });
});

test('a term can be edited with its retired programme still assigned', function (): void {
    $program = StudyProgram::factory()->forTenant($this->tenant)->archived()->create();
    $this->dutiable->update(['study_program_ids' => [$program->id]]);

    asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
        'study_program_ids' => [$program->id],
        'additional_email' => 'kontaktas@example.com',
    ])->assertSessionHasNoErrors();

    expect($this->dutiable->refresh()->studyPrograms->modelKeys())->toBe([$program->id])
        ->and($this->dutiable->additional_email)->toBe('kontaktas@example.com');
});

test('a term can be edited with its binned programme still assigned', function (): void {
    [$held, $other] = StudyProgram::factory()->forTenant($this->tenant)->count(2)->create();
    $this->dutiable->update(['study_program_ids' => [$held->id]]);
    $held->delete();
    $other->delete();
    $url = route('dutiables.update', $this->dutiable);

    asUser($this->dutyManager)->patch($url, ['study_program_ids' => [$held->id]])->assertSessionHasNoErrors();
    asUser($this->dutyManager)->patch($url, ['study_program_ids' => [$other->id]])->assertSessionHasErrors('study_program_ids.0');

    expect($this->dutiable->fresh()->studyPrograms->modelKeys())->toBe([$held->id]);
});

describe('assigning a nested duty', function (): void {
    test('previews the missing base and adds it only on request', function (bool $addBase): void {
        $base = Duty::factory()->for($this->dutyManagerDuty->institution)->create();
        $nested = Duty::factory()->for($base->institution)->create(['base_duty_id' => $base->id]);
        $payload = [
            'duty_id' => $nested->id,
            'user_id' => $this->regularUser->id,
            'start_date' => '2026-01-04',
            'end_date' => '2026-06-30',
        ];

        $preview = asUser($this->dutyManager)->postJson(route('dutiables.store'), $payload, [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'user_id,start_date,end_date',
        ])->assertNoContent()->assertHeader('Precognition-Success', 'true');
        expect(json_decode($preview->headers->get('Duty-Assignment-Options'), true))->toMatchArray([
            'base_term_missing' => ['duty_id' => $base->id, 'name' => $base->name],
            'can_add_base_term' => true,
        ])
            ->and($nested->dutiables()->count())->toBe(0)
            ->and($base->dutiables()->count())->toBe(0);

        asUser($this->dutyManager)->post(route('dutiables.store'), [
            ...$payload, 'add_base_term' => $addBase,
        ])->assertSessionHasNoErrors();
        $term = $nested->dutiables()->sole();
        expect($base->dutiables()->count())->toBe((int) $addBase);
        if ($addBase) {
            $baseTerm = $base->dutiables()->sole();
            expect($baseTerm->dutiable_id)->toBe($term->dutiable_id)
                ->and($baseTerm->start_date->toDateString())->toBe($term->start_date->toDateString())
                ->and($baseTerm->end_date->toDateString())->toBe($term->end_date->toDateString());
        }
    })->with([true, false]);

    test('leaves a partially overlapping base term alone', function (): void {
        $base = Duty::factory()->for($this->dutyManagerDuty->institution)->create();
        $nested = Duty::factory()->for($base->institution)->create(['base_duty_id' => $base->id]);
        $existing = Dutiable::factory()->forDuty($base)->forUser($this->regularUser)->create([
            'start_date' => '2026-03-01', 'end_date' => '2026-07-01',
        ]);
        $payload = [
            'duty_id' => $nested->id, 'user_id' => $this->regularUser->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-07-01',
        ];

        $preview = asUser($this->dutyManager)->postJson(route('dutiables.store'), $payload, [
            'Precognition' => 'true', 'Precognition-Validate-Only' => 'user_id,start_date,end_date',
        ])->assertNoContent();
        expect(json_decode($preview->headers->get('Duty-Assignment-Options'), true))->toMatchArray([
            'base_term_missing' => ['duty_id' => $base->id, 'name' => $base->name],
            'can_add_base_term' => false,
        ]);

        asUser($this->dutyManager)->postJson(route('dutiables.store'), [
            ...$payload, 'add_base_term' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('add_base_term');

        expect($nested->dutiables()->count())->toBe(0)
            ->and($base->dutiables()->sole()->id)->toBe($existing->id)
            ->and($existing->fresh()->start_date->toDateString())->toBe('2026-03-01');

        asUser($this->dutyManager)->post(route('dutiables.store'), $payload)->assertSessionHasNoErrors();
        expect($nested->dutiables()->count())->toBe(1);
    });

    test('checks delegate authorization and capacity independently on the base duty', function (bool $assignable): void {
        $hostingTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
        $institution = Institution::factory()->for($hostingTenant)->create();
        $base = Duty::factory()->for($institution)->create();
        $nested = Duty::factory()->for($institution)->create(['base_duty_id' => $base->id]);
        $nested->assignableTenants()->attach($this->tenant, ['quota' => 2]);

        if ($assignable) {
            $base->assignableTenants()->attach($this->tenant, ['quota' => 1]);
            Dutiable::factory()->forDuty($base)->forUser(makeUser($this->tenant))->active()->create([
                'tenant_id' => $this->tenant->id,
            ]);
        }

        $response = asUser($this->dutyManager)->postJson(route('dutiables.store'), [
            'duty_id' => $nested->id,
            'user_id' => $this->regularUser->id,
            'start_date' => today()->toDateString(),
            'add_base_term' => true,
        ]);
        if ($assignable) {
            $response->assertUnprocessable()->assertJsonValidationErrors('add_base_term');
        } else {
            $response->assertForbidden();
        }

        expect($nested->dutiables()->count())->toBe(0)
            ->and($base->dutiables()->count())->toBe((int) $assignable);
    })->with(['base quota is full' => true, 'base is outside the delegation' => false]);
});

test('assignment preview hides base coverage and identity from a delegate who cannot view the base', function (): void {
    $host = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
    $institution = Institution::factory()->for($host)->create();
    $base = Duty::factory()->for($institution)->create();
    $nested = Duty::factory()->for($institution)->create(['base_duty_id' => $base->id]);
    $nested->assignableTenants()->attach($this->tenant);
    Dutiable::factory()->forDuty($base)->forUser($this->regularUser)->create([
        'start_date' => '2026-01-01', 'end_date' => '2026-06-30',
    ]);

    expect($this->dutyManager->can('view', $base))->toBeFalse();
    foreach (['2026-06-01', '2026-07-01'] as $date) {
        $payload = [
            'duty_id' => $nested->id, 'user_id' => $this->regularUser->id,
            'start_date' => $date, 'end_date' => $date,
        ];
        $preview = asUser($this->dutyManager)->postJson(route('dutiables.store'), $payload, [
            'Precognition' => 'true', 'Precognition-Validate-Only' => 'user_id,start_date,end_date',
        ])->assertNoContent();

        expect(json_decode($preview->headers->get('Duty-Assignment-Options'), true))->toBe([
            'base_term_missing' => null, 'can_add_base_term' => false,
        ]);

        asUser($this->dutyManager)->postJson(route('dutiables.store'), [...$payload, 'add_base_term' => true])
            ->assertForbidden();
    }
});

test('assignment preview offers the base only if the actor can assign its responsibilities', function (): void {
    $base = Duty::factory()->for($this->dutyManagerDuty->institution)->create();
    $nested = Duty::factory()->for($base->institution)->create(['base_duty_id' => $base->id]);
    $role = Role::factory()->create();
    $role->givePermissionTo('news.update.*');
    $base->assignRole($role);
    $payload = [
        'duty_id' => $nested->id, 'user_id' => $this->regularUser->id,
        'start_date' => today()->toDateString(),
    ];

    $preview = asUser($this->dutyManager)->postJson(route('dutiables.store'), $payload, [
        'Precognition' => 'true', 'Precognition-Validate-Only' => 'user_id,start_date,end_date',
    ])->assertNoContent();
    expect(json_decode($preview->headers->get('Duty-Assignment-Options'), true))->toBe([
        'base_term_missing' => ['duty_id' => $base->id, 'name' => $base->name],
        'can_add_base_term' => false,
    ]);

    asUser($this->dutyManager)->postJson(route('dutiables.store'), [...$payload, 'add_base_term' => true])
        ->assertUnprocessable()->assertJsonValidationErrors('user_id');
    expect($nested->dutiables()->exists())->toBeFalse()
        ->and($base->dutiables()->exists())->toBeFalse();

    asUser($this->dutyManager)->post(route('dutiables.store'), $payload)->assertSessionHasNoErrors();
    expect($nested->dutiables()->exists())->toBeTrue();
});

test('moves the existing duty period with its dates, programmes, notes, contact and photo', function (): void {
    Storage::fake('spatieMediaLibrary');
    $photo = stageImage($this->dutyManager);
    $programme = StudyProgram::factory()->forTenant($this->tenant)->create();
    $target = Duty::factory()->for($this->dutyManagerDuty->institution)->create();
    $url = route('dutiables.update', $this->dutiable);

    asUser($this->dutyManager)->patch($url, [
        'photo_media' => ['id' => $photo->id],
        'description' => ['lt' => '<p>Pastaba</p>'],
        'study_program_ids' => [$programme->id],
        'additional_email' => 'kontaktas@example.com',
    ])->assertSessionHasNoErrors();

    $fields = ['start_date', 'end_date', 'description', 'additional_email', 'additional_photo'];
    $before = $this->dutiable->fresh()->only($fields);

    asUser($this->dutyManager)->from(route('duties.show', ['duty' => $this->dutyManagerDuty, 'dutiable' => $this->dutiable->id]))
        ->patch($url, ['duty_id' => $target->id])
        ->assertRedirect(route('duties.show', $target))
        ->assertSessionHasNoErrors();

    $this->dutiable->refresh();
    expect($this->dutiable->duty_id)->toBe($target->id)
        ->and($this->dutiable->only($fields))->toEqual($before)
        ->and($this->dutiable->studyPrograms->modelKeys())->toBe([$programme->id])
        ->and($this->dutiable->loadMissing('photoMedia')->photoMedia->id)->toBe($photo->id);
});

test('requires assignment access on both duties when moving a period', function (bool $outsideIsSource): void {
    $host = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
    $outside = Duty::factory()->for(Institution::factory()->for($host))->create();
    $term = $outsideIsSource
        ? Dutiable::factory()->forDuty($outside)->forUser($this->regularUser)->active()->create()
        : $this->dutiable;
    $target = $outsideIsSource ? $this->dutyManagerDuty : $outside;

    asUser($this->dutyManager)->patch(route('dutiables.update', $term), ['duty_id' => $target->id])->assertForbidden();
    expect($term->fresh()->duty_id)->toBe($term->duty_id);
})->with([true, false]);

test('refuses moving into a closed duty or institution', function (string $recordType, string $closedColumn): void {
    $institution = Institution::factory()->for($this->tenant)->create();
    $target = Duty::factory()->for($institution)->create();
    $record = $recordType === 'institution' ? $institution : $target;
    $record->forceFill([$closedColumn => now()])->saveQuietly();

    asUser($this->dutyManager)->patchJson(route('dutiables.update', $this->dutiable), ['duty_id' => $target->id])
        ->assertUnprocessable()->assertJsonValidationErrors('duty_id');
    expect($this->dutiable->fresh()->duty_id)->toBe($this->dutyManagerDuty->id);
})->with([
    ['institution', 'archived_at'],
    ['institution', 'deleted_at'],
    ['duty', 'archived_at'],
    ['duty', 'deleted_at'],
]);

test('refuses overlapping periods on the target even when their seat tenants differ', function (): void {
    $target = Duty::factory()->for($this->dutyManagerDuty->institution)->create();
    $target->assignableTenants()->attach($this->tenant);
    Dutiable::factory()->forDuty($target)->forUser($this->regularUser)->forTenant($this->tenant)->active()
        ->create(['start_date' => today()]);

    asUser($this->dutyManager)->patchJson(route('dutiables.update', $this->dutiable), ['duty_id' => $target->id])
        ->assertUnprocessable()->assertJsonValidationErrors(['duty_id' => __('dutiables.assign.already_assigned')]);
    expect($this->dutiable->fresh()->duty_id)->toBe($this->dutyManagerDuty->id);
});

test('enforces quota when a period moves onto a delegated seat', function (bool $alreadyDelegated): void {
    $host = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
    $target = Duty::factory()->for(Institution::factory()->for($host))->create();
    $target->assignableTenants()->attach($this->tenant, ['quota' => 1]);
    if ($alreadyDelegated) {
        $this->dutiable->update(['tenant_id' => $this->tenant->id]);
    }
    $other = Dutiable::factory()->forDuty($target)->forTenant($this->tenant)->active()->create();

    asUser($this->dutyManager)->patchJson(route('dutiables.update', $this->dutiable), ['duty_id' => $target->id])
        ->assertUnprocessable()->assertJsonValidationErrors(['duty_id' => __('dutiables.assign.quota_exceeded', ['quota' => 1])]);
    expect($this->dutiable->fresh()->duty_id)->toBe($this->dutyManagerDuty->id);

    $other->delete();
    asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), ['duty_id' => $target->id])
        ->assertSessionHasNoErrors();
    expect($this->dutiable->fresh()->duty_id)->toBe($target->id)
        ->and($this->dutiable->fresh()->tenant_id)->toBe($this->tenant->id);
})->with(['existing quota seat' => true, 'new quota seat' => false]);

test('drops a carried seat tenant the target duty does not offer, and refuses one sent for it', function (): void {
    $target = Duty::factory()->for($this->dutyManagerDuty->institution)->create();
    $this->dutiable->update(['tenant_id' => $this->tenant->id]);

    asUser($this->dutyManager)->patchJson(route('dutiables.update', $this->dutiable), ['duty_id' => $target->id, 'tenant_id' => $this->tenant->id])
        ->assertUnprocessable()->assertJsonValidationErrors('tenant_id');
    expect($this->dutiable->fresh()->duty_id)->toBe($this->dutyManagerDuty->id);

    asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), ['duty_id' => $target->id])
        ->assertSessionHasNoErrors();
    expect($this->dutiable->fresh()->duty_id)->toBe($target->id)
        ->and($this->dutiable->fresh()->tenant_id)->toBeNull();
});

test('resolves a delegated seat when the old seat tenant is offered but outside the actor’s scope', function (): void {
    [$host, $oldSeatTenant] = Tenant::query()->whereKeyNot($this->tenant->id)->limit(2)->get();
    $target = Duty::factory()->for(Institution::factory()->for($host))->create();
    $otherDuty = Duty::factory()->for(Institution::factory()->for($oldSeatTenant))->create();
    Dutiable::factory()->forDuty($otherDuty)->forUser($this->regularUser)->active()->create();
    $target->assignableTenants()->attach([$this->tenant->id, $oldSeatTenant->id]);
    $this->dutiable->update(['tenant_id' => $oldSeatTenant->id]);

    asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), ['duty_id' => $target->id])
        ->assertSessionHasNoErrors();

    expect($this->dutiable->fresh()->duty_id)->toBe($target->id)
        ->and($this->dutiable->fresh()->tenant_id)->toBe($this->tenant->id);
});

test('keeps an institution-closed period on its duty after the institution is unarchived', function (): void {
    $target = Duty::factory()->for($this->dutyManagerDuty->institution)->create();
    $this->dutiable->forceFill([
        'start_date' => today()->subWeek(),
        'end_date' => today()->subDay(),
        'ended_by_institution_deactivation' => true,
    ])->save();

    asUser($this->dutyManager)->patchJson(route('dutiables.update', $this->dutiable), ['duty_id' => $target->id])
        ->assertUnprocessable()->assertJsonValidationErrors(['duty_id' => __('dutiables.assign.move_closed_period')]);
    expect($this->dutiable->fresh()->duty_id)->toBe($this->dutyManagerDuty->id);
});

test('a move into a nested duty requires coverage after removing the old period', function (): void {
    $base = $this->dutyManagerDuty;
    $nested = Duty::factory()->for($base->institution)->create(['base_duty_id' => $base->id]);
    $url = route('dutiables.update', $this->dutiable);
    $payload = ['duty_id' => $nested->id];

    asUser($this->dutyManager)->patchJson($url, $payload)
        ->assertUnprocessable()->assertJsonValidationErrors(['duty_id' => __('dutiables.nesting.base_term_required')]);

    Dutiable::factory()->forDuty($base)->forUser($this->regularUser)->active()
        ->create(['start_date' => $this->dutiable->start_date]);
    asUser($this->dutyManager)->patch($url, $payload)->assertSessionHasNoErrors();
    expect($this->dutiable->fresh()->duty_id)->toBe($nested->id);
});

test('a base term cannot move away while the member holds a duty chosen from it', function (): void {
    $base = $this->dutyManagerDuty;
    [$nested, $target] = Duty::factory()->count(2)->for($base->institution)->create();
    $nested->update(['base_duty_id' => $base->id]);
    $this->dutiable->update(['start_date' => today()->subMonth(), 'end_date' => null]);
    Dutiable::factory()->forDuty($nested)->forUser($this->regularUser)->create(['start_date' => today()->subWeek(), 'end_date' => null]);
    $url = route('dutiables.update', $this->dutiable);

    asUser($this->dutyManager)->patchJson($url, ['duty_id' => $target->id])->assertUnprocessable()
        ->assertJsonValidationErrors(['duty_id' => __('dutiables.nesting.move_leaves_nested', ['duty' => (string) $nested->name])]);

    Dutiable::factory()->forDuty($base)->forUser($this->regularUser)->create(['start_date' => today()->subMonth(), 'end_date' => null]);
    asUser($this->dutyManager)->patch($url, ['duty_id' => $target->id])->assertSessionHasNoErrors();
    expect($this->dutiable->fresh()->duty_id)->toBe($target->id);
});

test('retires old derived seats even when the new duty has no ex officio targets', function (bool $future): void {
    [$oldSeatDuty, $target] = Duty::factory()->count(2)->for($this->dutyManagerDuty->institution)->create();
    $this->dutyManagerDuty->exOfficioTargetDuties()->attach($oldSeatDuty);
    $this->dutiable->update(['start_date' => $future ? today()->addDay() : today()->subWeek()]);
    $seat = $this->dutiable->derivedDutiables()->sole();

    asUser($this->dutyManager)->patchJson(route('dutiables.update', $seat), ['duty_id' => $target->id])
        ->assertUnprocessable()->assertJsonValidationErrors(['duty_id' => __('dutiables.assign.move_ex_officio')]);

    asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), ['duty_id' => $target->id])
        ->assertSessionHasNoErrors();

    if ($future) {
        expect($seat->fresh())->toBeNull();
    } else {
        expect($seat->fresh()->end_date->toDateString())->toBe(today()->subDay()->toDateString());
    }
})->with([false, true]);

test('creates the destination’s ex officio seat after a move', function (): void {
    [$target, $seatDuty] = Duty::factory()->count(2)->for($this->dutyManagerDuty->institution)->create();
    $target->exOfficioTargetDuties()->attach($seatDuty);

    asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), ['duty_id' => $target->id])
        ->assertSessionHasNoErrors();

    $seat = $this->dutiable->derivedDutiables()->sole();
    expect($seat->duty_id)->toBe($seatDuty->id)
        ->and($seat->start_date->toDateString())->toBe($this->dutiable->start_date->toDateString());
});

test('assignment forms refuse a visible photo of a different person', function (): void {
    Storage::fake('spatieMediaLibrary');
    $foreign = setPersonPhoto($this->dutyManager, 'profile_photo');
    $member = User::factory()->create();

    asUser($this->dutyManager)->post(route('dutiables.store'), [
        'duty_id' => $this->dutyManagerDuty->id, 'user_id' => $member->id,
        'photo_media' => ['id' => $foreign->id],
    ])->assertSessionHasErrors('photo_media.id');
    asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
        'photo_media' => ['id' => $foreign->id],
    ])->assertSessionHasErrors('photo_media.id');
});

test('a duty outside integration coordination cannot be given a curators photo', function (): void {
    Storage::fake('spatieMediaLibrary');
    $photo = stageImage($this->dutyManager);

    asUser($this->dutyManager)->patch(route('dutiables.update', $this->dutiable), [
        'curator_lead_photo_media' => ['id' => $photo->id],
    ])->assertSessionHasErrors('curator_lead_photo_media');
});
