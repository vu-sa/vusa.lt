<?php

use App\Actions\Media\SyncPersonPhoto;
use App\Enums\SystemDutyType;
use App\Enums\TenantType;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SystemDutyTypes;
use App\Settings\DutyTypeSettings;
use App\Support\MorphMap;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();

    // Create role if it doesn't exist and sync permissions (replaces existing permissions)
    $role = Role::firstOrCreate(['name' => ResponsibilitySeeder::UNIT_COMMUNICATION, 'guard_name' => 'web']);
    $role->syncPermissions([
        'duties.read.padalinys',
        'duties.create.padalinys',
        'duties.update.padalinys',
        'duties.delete.padalinys',
        'institutions.read.padalinys',
        'institutions.create.padalinys',
    ]);

    $this->regularUser = makeUser($this->tenant);
    $this->dutyManager = makeUser($this->tenant);
    $this->dutyManagerDuty = $this->dutyManager->duties()->first();
    $this->dutyManagerDuty->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);

    // Create institution with duty for testing
    $this->institution = Institution::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->duty = Duty::factory()->create([
        'institution_id' => $this->institution->id,
        'places_to_occupy' => 3,
    ]);
});

describe('wizard page access', function (): void {
    test('unauthorized user cannot access wizard', function (): void {
        $response = asUser($this->regularUser)->get(route('duties.updateUsersWizard'));
        expect($response->status())->toBe(403);
    });

    test('authorized user can access wizard', function (): void {
        $response = asUser($this->dutyManager)->get(route('duties.updateUsersWizard'));
        $response->assertStatus(200);
    });

    test('wizard page returns correct data structure', function (): void {
        $response = asUser($this->dutyManager)->get(route('duties.updateUsersWizard'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/People/DutyUserUpdateWizard')
            // Immediate data (loaded on page load)
            ->has('institutions')
            ->has('assignableTenants')
            ->has('institutionTypes')
            ->has('studyPrograms')
            // Lazy-loaded data (NOT present on initial load, loaded via partial reload)
            ->missing('users')
            ->missing('dutyTypes')
        );
    });

    test('wizard sends study programs and loads attachable duty types on request', function (): void {
        $program = StudyProgram::factory()->for($this->tenant)->create(['languages' => ['en']]);
        $type = DutyType::factory()->create();
        $this->dutyManager->givePermissionTo('roles.update.*');

        asUserWithInertia($this->dutyManager)->get(route('duties.updateUsersWizard'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->missing('users')
            ->missing('dutyTypes')
            ->where('studyPrograms', fn ($rows) => collect($rows)->firstWhere('id', $program->id)['languages'] === ['en'])
            ->reloadOnly('dutyTypes', fn (Assert $partial) => $partial
                ->where('dutyTypes', fn ($rows) => collect($rows)->pluck('id')->contains($type->id))
                ->missing('users')));
    });

    test('wizard retains the retired programme of a listed duty holder', function (): void {
        $assigned = StudyProgram::factory()->forTenant($this->tenant)->archived()->create();
        $unassigned = StudyProgram::factory()->forTenant($this->tenant)->archived()->create();
        $this->duty->forceFill(['archived_at' => null])->save();
        Dutiable::factory()->active()->forDuty($this->duty)->withStudyProgram($assigned)->create();

        asUserWithInertia($this->dutyManager)->get(route('duties.updateUsersWizard'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('studyPrograms', function ($programs) use ($assigned, $unassigned): bool {
                $ids = collect($programs)->pluck('id');

                return $ids->contains($assigned->id) && ! $ids->contains($unassigned->id);
            }));
    });

    test('wizard includes institution types for creation', function (): void {
        // Create some institution types
        $type = InstitutionType::factory()->create([
            'title' => ['lt' => 'Test InstitutionType', 'en' => 'Test InstitutionType'],
        ]);

        $response = asUser($this->dutyManager)->get(route('duties.updateUsersWizard'));

        $response->assertInertia(fn (Assert $page) => $page
            ->has('institutionTypes')
        );

        // Verify the type we created is in the response
        $types = collect($response->original->getData()['page']['props']['institutionTypes']);
        expect($types->pluck('id')->contains($type->id))->toBeTrue();
    });
});

describe('batch update users', function (): void {
    test('unauthorized user cannot batch update', function (): void {
        $response = asUser($this->regularUser)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [],
        ]);

        expect($response->status())->toBe(403);
    });

    test('authorized user can add user to duty', function (): void {
        $newUser = makeUser($this->tenant);

        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [
                [
                    'user_id' => $newUser->id,
                    'action' => 'add',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addYear()->toDateString(),
                ],
            ],
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('dutiables', [
            'duty_id' => $this->duty->id,
            'dutiable_id' => $newUser->id,
            'dutiable_type' => MorphMap::alias(User::class),
        ]);
    });

    test('authorized user can remove user from duty sets end date', function (): void {
        $existingUser = makeUser($this->tenant);
        $endDate = now()->toDateString();

        // First add the user
        $this->duty->users()->attach($existingUser->id, [
            'start_date' => now()->subMonth(),
            'end_date' => null,
        ]);

        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [
                [
                    'user_id' => $existingUser->id,
                    'action' => 'remove',
                    'end_date' => $endDate,
                ],
            ],
        ]);

        $response->assertRedirect();

        // Removal sets end_date rather than detaching
        $pivot = $this->duty->fresh()->users()->where('users.id', $existingUser->id)->first();
        expect($pivot)->not->toBeNull()
            ->and($pivot->pivot->end_date->toDateString())->toBe($endDate);
    });

    test('re-adding a former holder starts a new term and keeps the old one', function (): void {
        $former = makeUser($this->tenant);
        $this->duty->users()->attach($former->id, ['start_date' => '2022-09-01', 'end_date' => '2023-08-31']);
        $start = now()->toDateString();

        asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [['user_id' => $former->id, 'action' => 'add', 'start_date' => $start]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $terms = $this->duty->dutiables()->where('dutiable_id', $former->id)->orderBy('start_date')->get();

        expect($terms)->toHaveCount(2)
            ->and($terms[0]->start_date->toDateString())->toBe('2022-09-01')
            ->and($terms[0]->end_date->toDateString())->toBe('2023-08-31')
            ->and($terms[1]->start_date->toDateString())->toBe($start)
            ->and($terms[1]->end_date)->toBeNull();
    });

    test('removing without an end date ends the term yesterday', function (): void {
        $holder = makeUser($this->tenant);
        $this->duty->users()->attach($holder->id, ['start_date' => now()->subMonth()]);

        asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [['user_id' => $holder->id, 'action' => 'remove']],
        ])->assertSessionHasNoErrors()->assertRedirect();

        expect($this->duty->dutiables()->where('dutiable_id', $holder->id)->sole()->end_date->toDateString())
            ->toBe(today()->subDay()->toDateString());
    });

    test('removing an upcoming holder without an end date withdraws the term', function (): void {
        $upcoming = makeUser($this->tenant);
        $this->duty->users()->attach($upcoming->id, ['start_date' => now()->addMonth()]);

        asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [['user_id' => $upcoming->id, 'action' => 'remove']],
        ])->assertSessionHasNoErrors()->assertRedirect();

        expect($this->duty->dutiables()->where('dutiable_id', $upcoming->id)->exists())->toBeFalse();
    });

    test('changing a current holder without dates keeps the term dates', function (): void {
        $holder = makeUser($this->tenant);
        $this->duty->users()->attach($holder->id, ['start_date' => '2025-09-01', 'end_date' => now()->addYear()->toDateString()]);
        $program = StudyProgram::factory()->create();

        asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [['user_id' => $holder->id, 'action' => 'add', 'study_program_ids' => [$program->id]]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $term = $this->duty->dutiables()->where('dutiable_id', $holder->id)->sole();

        expect($term->start_date->toDateString())->toBe('2025-09-01')
            ->and($term->end_date->toDateString())->toBe(now()->addYear()->toDateString())
            ->and($term->studyPrograms->modelKeys())->toBe([$program->id]);
    });

    test('adding a current holder for the next term keeps the running term', function (): void {
        $holder = makeUser($this->tenant);
        $currentEnd = today()->addMonths(2);
        $this->duty->users()->attach($holder->id, ['start_date' => today()->subYear(), 'end_date' => $currentEnd]);
        $add = fn (string $start) => asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [[
                'user_id' => $holder->id, 'action' => 'add', 'start_date' => $start, 'end_date' => today()->addYears(2)->toDateString(),
            ]],
        ]);

        $add($currentEnd->toDateString())->assertSessionHasErrors('user_id');
        expect($this->duty->dutiables()->where('dutiable_id', $holder->id)->count())->toBe(1);

        $add($currentEnd->copy()->addDay()->toDateString())->assertSessionHasNoErrors();

        $terms = $this->duty->dutiables()->where('dutiable_id', $holder->id)->orderBy('start_date')->get();
        expect($terms)->toHaveCount(2)
            ->and($terms[0]->start_date->toDateString())->toBe(today()->subYear()->toDateString())
            ->and($terms[0]->end_date->toDateString())->toBe($currentEnd->toDateString())
            ->and($terms[1]->start_date->toDateString())->toBe($currentEnd->copy()->addDay()->toDateString());
    });

    test('can add multiple users in single batch', function (): void {
        $user1 = makeUser($this->tenant);
        $user2 = makeUser($this->tenant);

        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [
                [
                    'user_id' => $user1->id,
                    'action' => 'add',
                    'start_date' => now()->toDateString(),
                ],
                [
                    'user_id' => $user2->id,
                    'action' => 'add',
                    'start_date' => now()->toDateString(),
                ],
            ],
        ]);

        $response->assertRedirect();

        expect($this->duty->fresh()->users()->count())->toBe(2);
    });

    test('batch assignment preserves omitted study details and clears submitted empty ones', function (): void {
        $newUser = makeUser($this->tenant);
        $programmes = StudyProgram::factory()->forTenant($this->tenant)->count(2)->create()->modelKeys();
        $change = ['user_id' => $newUser->id, 'action' => 'add'];
        $url = route('duties.batchUpdateUsers', $this->duty);

        asUser($this->dutyManager)->post($url, ['user_changes' => [[
            ...$change, 'start_date' => today()->toDateString(),
            'study_program_ids' => $programmes, 'study_degrees' => ['BA', 'MA'],
        ]]])->assertSessionHasNoErrors();
        asUser($this->dutyManager)->post($url, ['user_changes' => [$change]])->assertSessionHasNoErrors();

        $term = $newUser->dutiables()->where('duty_id', $this->duty->id)->sole();
        expect($term->studyPrograms->modelKeys())->toBe($programmes)
            ->and($term->studyDegreeValues())->toBe(['BA', 'MA']);

        asUser($this->dutyManager)->post($url, ['user_changes' => [[
            ...$change, 'study_program_ids' => [], 'study_degrees' => null,
        ]]])->assertSessionHasNoErrors();

        expect($term->refresh()->studyPrograms->modelKeys())->toBeEmpty()
            ->and($term->studyDegreeValues())->toBeEmpty();
    });

    test('batch assignment ignores a submitted informational seat count', function (): void {
        $this->duty->update(['places_to_occupy' => 3]);
        $newUser = makeUser($this->tenant);

        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [
                [
                    'user_id' => $newUser->id,
                    'action' => 'add',
                    'start_date' => now()->toDateString(),
                ],
            ],
            'places_to_occupy' => 5,
        ]);

        $response->assertRedirectToRoute('duties.show', $this->duty);

        expect($this->duty->fresh()->places_to_occupy)->toBe(3);
        $this->assertDatabaseHas('dutiables', ['duty_id' => $this->duty->id, 'dutiable_id' => $newUser->id]);
    });
});

describe('validation', function (): void {
    test('user_changes is required', function (): void {
        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), []);

        $response->assertStatus(302)
            ->assertSessionHasErrors('user_changes');
    });

    test('user_id is required in user_changes', function (): void {
        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [
                [
                    'action' => 'add',
                ],
            ],
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('user_changes.0.user_id');
    });

    test('action must be valid', function (): void {
        $newUser = makeUser($this->tenant);

        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [
                [
                    'user_id' => $newUser->id,
                    'action' => 'invalid',
                ],
            ],
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('user_changes.0.action');
    });

    test('batch assignment may exceed the informational seat count', function (): void {
        $this->duty->update(['places_to_occupy' => 1]);
        $newUser = makeUser($this->tenant);

        asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [['user_id' => $newUser->id, 'action' => 'add']],
            'places_to_occupy' => -1,
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('duties.show', $this->duty);

        $this->assertDatabaseHas('dutiables', ['duty_id' => $this->duty->id, 'dutiable_id' => $newUser->id]);
        expect($this->duty->fresh()->places_to_occupy)->toBe(1);
    });
});

describe('tenant isolation', function (): void {
    test('cannot batch update duty from different tenant', function (): void {
        $otherTenant = Tenant::factory()->create();
        $otherInstitution = Institution::factory()->create(['tenant_id' => $otherTenant->id]);
        $otherDuty = Duty::factory()->create(['institution_id' => $otherInstitution->id]);
        $newUser = makeUser($this->tenant);

        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $otherDuty), [
            'user_changes' => [
                [
                    'user_id' => $newUser->id,
                    'action' => 'add',
                ],
            ],
        ]);

        expect($response->status())->toBe(403);
    });
});

describe('new user creation', function (): void {
    test('can create new users through batch update with temp_id', function (): void {
        // Give the duty manager permission to create users
        $this->dutyManagerDuty->givePermissionTo('users.create.padalinys');

        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [
                [
                    'user_id' => 'new-1234567890',
                    'action' => 'add',
                    'start_date' => now()->toDateString(),
                ],
            ],
            'new_users' => [
                [
                    'name' => 'New Test User',
                    'email' => 'newuser@test.com',
                    'phone' => '+37060000000',
                    'temp_id' => 'new-1234567890',
                ],
            ],
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('users', [
            'name' => 'New Test User',
            'email' => 'newuser@test.com',
        ]);

        // Verify user is attached to duty
        $newUser = User::where('email', 'newuser@test.com')->first();
        expect($newUser)->not->toBeNull()
            ->and($this->duty->users()->where('dutiable_id', $newUser->id)->exists())->toBeTrue();
    });

    test('new user creation requires temp_id', function (): void {
        $this->dutyManagerDuty->givePermissionTo('users.create.padalinys');

        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [
                [
                    'user_id' => 'new-123',
                    'action' => 'add',
                ],
            ],
            'new_users' => [
                [
                    'name' => 'New User Without Temp ID',
                    'email' => 'notempid@test.com',
                    // Missing temp_id
                ],
            ],
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('new_users.0.temp_id');
    });

    test('new user email must be unique', function (): void {
        $existingUser = makeUser($this->tenant);
        $this->dutyManagerDuty->givePermissionTo('users.create.padalinys');

        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [],
            'new_users' => [
                [
                    'name' => 'Duplicate User',
                    'email' => $existingUser->email,
                    'temp_id' => 'new-duplicate',
                ],
            ],
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('new_users.0.email');
    });

    test('cannot create new users without users.create.padalinys permission', function (): void {
        // Don't give the permission - dutyManager only has duty permissions by default

        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [
                [
                    'user_id' => 'new-noperm',
                    'action' => 'add',
                ],
            ],
            'new_users' => [
                [
                    'name' => 'Unauthorized User',
                    'email' => 'unauthorized@test.com',
                    'temp_id' => 'new-noperm',
                ],
            ],
        ]);

        $response->assertForbidden();

        $this->assertDatabaseMissing('users', [
            'email' => 'unauthorized@test.com',
        ]);
    });
});

describe('security validations', function (): void {
    test('rejects invalid user_id that does not exist in database', function (): void {
        $fakeUserId = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';

        $response = asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
            'user_changes' => [
                [
                    'user_id' => $fakeUserId,
                    'action' => 'add',
                ],
            ],
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('user_changes.0.user_id');
    });

});

test('batch assignments keep language overrides per person', function (): void {
    $program = StudyProgram::factory()->for($this->tenant)->create(['languages' => ['lt']]);
    $users = User::factory()->count(2)->create();

    $changes = $users->map(fn (User $user): array => [
        'user_id' => $user->id,
        'action' => 'add',
        'study_program_ids' => [$program->id],
        'languages' => ['en'],
    ])->all();

    asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), ['user_changes' => $changes])
        ->assertSessionHasNoErrors();

    $pivots = $this->duty->users()->get()->pluck('pivot');
    expect($pivots)->toHaveCount(2)
        ->and($pivots->map(fn ($term) => $term->toArray()['languages'])->all())->toBe([['en'], ['en']]);

    $changes[0]['languages'] = ['en', 'en'];
    $this->post(route('duties.batchUpdateUsers', $this->duty), ['user_changes' => $changes])
        ->assertSessionHasErrors('user_changes.0.languages');

    $changes[0]['languages'] = ['other'];
    $this->post(route('duties.batchUpdateUsers', $this->duty), ['user_changes' => $changes])
        ->assertSessionHasErrors('user_changes.0.languages.0');

    $changes[0]['languages'] = [];
    $this->post(route('duties.batchUpdateUsers', $this->duty), ['user_changes' => $changes])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('dutiables', [
        'duty_id' => $this->duty->id,
        'dutiable_id' => $users[0]->id,
        'languages' => null,
    ]);
});

test('a handover keeps the dates and submitted study details and leaves personal overrides on the outgoing term', function (): void {
    $outgoing = makeUser($this->tenant);
    $incoming = makeUser($this->tenant);
    $programme = StudyProgram::factory()->forTenant($this->tenant)->archived()->create();
    $note = ['lt' => 'Kitų programų studentai', 'en' => 'Students from other programmes'];
    $start = today()->addWeek();
    $lastDay = $start->copy()->subDay()->toDateString();
    $term = Dutiable::factory()->active()->forDuty($this->duty)->forUser($outgoing)->withStudyProgram($programme)->create([
        'study_degrees' => ['BA'],
        'languages' => ['en'],
        'study_program_note' => $note,
        'description' => ['lt' => '<p>Aprašymas</p>', 'en' => '<p>Description</p>'],
        'additional_email' => 'outgoing@example.com',
        'additional_photo' => '/uploads/outgoing.jpg',
    ]);

    asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
        'return_to' => 'curators',
        'user_changes' => [
            [
                'user_id' => $incoming->id,
                'action' => 'add',
                'start_date' => $start->toDateString(),
                'study_program_ids' => [$programme->id],
                'study_degrees' => ['BA'],
                'languages' => ['en'],
                'study_program_note' => $note,
            ],
            ['user_id' => $outgoing->id, 'action' => 'remove', 'end_date' => $lastDay],
        ],
    ])->assertSessionHasNoErrors()
        ->assertRedirectToRoute('duties.updateUsersWizard', ['mode' => 'curators', 'tenant' => $this->tenant->id])
        ->assertSessionHas('success', __('dutiables.assign.members_updated'));

    expect($term->fresh()->end_date->toDateString())->toBe($lastDay);
    $incomingTerm = $incoming->dutiables()->where('duty_id', $this->duty->id)->sole();
    expect($incomingTerm->start_date->toDateString())->toBe($start->toDateString())
        ->and($incomingTerm->end_date)->toBeNull()
        ->and($incomingTerm->studyPrograms->modelKeys())->toBe([$programme->id])
        ->and($incomingTerm->studyDegreeValues())->toBe(['BA'])
        ->and($incomingTerm->assignedLanguages())->toBe(['en'])
        ->and($incomingTerm->getTranslations('study_program_note'))->toBe($note)
        ->and($incomingTerm->getTranslations('description'))->toBeEmpty()
        ->and($incomingTerm->additional_email)->toBeNull()
        ->and($incomingTerm->additional_photo)->toBeNull();
});

describe('a handover opened before someone else saved', function (): void {
    beforeEach(function (): void {
        $this->programmes = StudyProgram::factory()->count(3)->forTenant($this->tenant)->create();
        $this->people = ['staying' => makeUser($this->tenant), 'outgoing' => makeUser($this->tenant)];
        $this->terms = collect($this->people)->values()->map(fn (User $user, int $index) => Dutiable::factory()->active()
            ->forDuty($this->duty)->forUser($user)->withStudyProgram($this->programmes[$index])
            ->create(['study_degrees' => ['BA'], 'study_program_note' => ['lt' => '1 kursas']]));
        $this->payload = [
            'user_changes' => [
                [
                    'user_id' => $this->people['staying']->id, 'action' => 'add', 'term_id' => $this->terms[0]->id,
                    'study_program_ids' => [$this->programmes[1]->id, $this->programmes[0]->id], 'study_degrees' => ['BA'],
                ],
                ['user_id' => $this->people['outgoing']->id, 'action' => 'remove', 'end_date' => today()->toDateString()],
            ],
            'expected_terms' => $this->terms->map(fn (Dutiable $term, int $index): array => [
                'id' => $term->id, 'user_id' => $term->dutiable_id,
                'study_program_ids' => [$this->programmes[$index]->id], 'study_degrees' => ['BA'],
                'languages' => null, 'study_program_note' => ['lt' => '1 kursas', 'en' => ''],
            ])->all(),
        ];
    });

    test('goes through while the terms are as the page showed them', function (): void {
        asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), $this->payload)->assertSessionHasNoErrors();

        expect($this->terms[0]->fresh()->studyPrograms->modelKeys())->toBe([$this->programmes[1]->id, $this->programmes[0]->id])
            ->and($this->terms[1]->fresh()->end_date->toDateString())->toBe(today()->toDateString());
    });

    test('is refused by name and saves nothing once a term was edited', function (int $index, Closure $edit): void {
        $edit($this->terms[$index]->fresh(), $this->programmes[2]);
        $programmes = $this->terms[0]->fresh()->studyPrograms->modelKeys();
        $end = $this->terms[1]->fresh()->end_date;

        asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), $this->payload)
            ->assertSessionHasErrors(["expected_terms.$index" => __('dutiables.assign.term_changed', ['name' => $this->terms[$index]->dutiable->name])]);

        expect($this->terms[0]->fresh()->studyPrograms->modelKeys())->toBe($programmes)
            ->and($this->terms[1]->fresh()->end_date?->toDateString())->toBe($end?->toDateString());
    })->with([
        'programme added to the person staying' => [0, fn (Dutiable $term, StudyProgram $programme) => $term->studyPrograms()->attach($programme, ['position' => 1])],
        'note changed for the person leaving' => [1, fn (Dutiable $term) => $term->update(['study_program_note' => ['lt' => '2 kursas']])],
        'term of the person staying ended' => [0, fn (Dutiable $term) => $term->update(['end_date' => today()->subDay()->toDateString()])],
    ]);

    test('a term to extend has to come with what the page showed for it', function (): void {
        unset($this->payload['expected_terms']);

        asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), $this->payload)
            ->assertSessionHasErrors('user_changes.0.term_id');
    });
});

test('batch additions attach a new person’s profile photo and an existing person’s term photo', function (): void {
    Storage::fake('spatieMediaLibrary');
    $this->dutyManagerDuty->givePermissionTo('users.create.padalinys');
    $existing = makeUser($this->tenant);
    $profile = stageImage($this->dutyManager, 'existing.png');
    app(SyncPersonPhoto::class)->execute($existing, 'profile_photo', ['id' => $profile->id], $this->dutyManager);
    $newProfile = stageImage($this->dutyManager, 'new.png');
    $termPhoto = stageImage($this->dutyManager, 'term.png');

    asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
        'user_changes' => [
            ['user_id' => $existing->id, 'action' => 'add', 'photo_media' => ['id' => $termPhoto->id, 'focal_point' => '40% 30%']],
            ['user_id' => 'new-person', 'action' => 'add'],
        ],
        'new_users' => [[
            'name' => 'New Member', 'email' => 'new-profile@example.com', 'temp_id' => 'new-person',
            'profile_photo_media' => ['id' => $newProfile->id],
        ]],
    ])->assertSessionHasNoErrors();

    $new = User::query()->where('email', 'new-profile@example.com')->sole();
    $newTerm = $new->dutiables()->where('duty_id', $this->duty->id)->sole();
    $existingTerm = $existing->dutiables()->where('duty_id', $this->duty->id)->sole();
    expect($new->loadMissing('profilePhotoMedia')->profilePhotoMedia->id)->toBe($newProfile->id)
        ->and($newTerm->loadMissing('photoMedia')->photoMedia)->toBeNull()
        ->and($existing->fresh()->loadMissing('profilePhotoMedia')->profilePhotoMedia->id)->toBe($profile->id)
        ->and($existingTerm->loadMissing('photoMedia')->photoMedia->id)->toBe($termPhoto->id)
        ->and($existingTerm->loadMissing('photoMedia')->photoMedia->getCustomProperty('focal_point'))->toBe('40% 30%');
});

test('another person’s upload refuses the whole batch', function (bool $onProfile): void {
    Storage::fake('spatieMediaLibrary');
    $this->dutyManagerDuty->givePermissionTo('users.create.padalinys');
    $term = Dutiable::factory()->active()->forDuty($this->duty)->create();
    $incoming = makeUser($this->tenant);
    $upload = stageImage($this->regularUser);
    $ref = ['id' => $upload->id];

    asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
        'user_changes' => [
            ['user_id' => $term->dutiable_id, 'action' => 'remove'],
            ['user_id' => 'new-person', 'action' => 'add'],
            ['user_id' => $incoming->id, 'action' => 'add', ...($onProfile ? [] : ['photo_media' => $ref])],
        ],
        'new_users' => [[
            'temp_id' => 'new-person', 'name' => 'New Member', 'email' => 'refused@example.com',
            ...($onProfile ? ['profile_photo_media' => $ref] : []),
        ]],
    ])->assertSessionHasErrors($onProfile ? 'new_users.0.profile_photo_media.id' : 'user_changes.2.photo_media.id');

    $this->assertDatabaseMissing('users', ['email' => 'refused@example.com']);
    expect($this->duty->dutiables()->sole()->id)->toBe($term->id)
        ->and($term->fresh()->end_date)->toBeNull()
        ->and($upload->fresh()->model_id)->toBe($upload->model_id);
})->with(['profile photo' => true, 'term photo' => false]);

test('the batch refuses a submitted return URL', function (): void {
    $holder = makeUser($this->tenant);

    asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
        'return_to' => 'https://example.com/',
        'user_changes' => [['user_id' => $holder->id, 'action' => 'add']],
    ])->assertSessionHasErrors('return_to');

    expect($this->duty->dutiables()->exists())->toBeFalse();
});

test('the wizard returns manageable curator subtypes and full term details with private fields redacted elsewhere', function (): void {
    $root = DutyType::factory()->create();
    $subtype = DutyType::factory()->create(['parent_id' => $root->id]);
    $otherType = DutyType::factory()->create();
    app(DutyTypeSettings::class)->fill([SystemDutyType::Curator->settingKey() => $root->id])->save();
    app(SystemDutyTypes::class)->flush();

    $this->dutyManager->givePermissionTo('duties.create.*');
    $this->duty->types()->attach($subtype);
    $otherDuty = Duty::factory()->for($this->institution)->create();
    $otherDuty->types()->attach($otherType);
    $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->whereIn('type', TenantType::representationalValues())->firstOrFail();
    $unmanaged = Duty::factory()->for(Institution::factory()->for($otherTenant))->create();
    $unmanaged->types()->attach($root);

    $programme = StudyProgram::factory()->forTenant($this->tenant)->create();
    $holder = User::factory()->create(['profile_photo_focal_point' => '35% 45%']);
    $term = Dutiable::factory()->active()->forDuty($this->duty)->forUser($holder)->withStudyProgram($programme)->create([
        'languages' => ['lt', 'en'],
        'study_degrees' => ['BA'],
        'study_program_note' => ['en' => 'English note'],
        'description' => ['lt' => '<p>Aprašymas</p>', 'en' => '<p>Description</p>'],
        'additional_email' => 'curator@example.com',
        'additional_photo' => '/uploads/curator.jpg',
    ]);
    $blank = Dutiable::factory()->active()->forDuty($this->duty)->create(['description' => ['lt' => '<p></p>']]);
    DB::table('dutiables')->where('id', $blank->id)->update(['study_program_note' => '{"en":null}']);
    $private = Dutiable::factory()->active()->forDuty($unmanaged)->create([
        'study_program_note' => ['lt' => 'Privati pastaba'],
        'description' => ['lt' => '<p>Privatus aprašymas</p>'],
        'additional_email' => 'private@example.com',
    ]);

    $response = asUser($this->dutyManager)->get(route('duties.updateUsersWizard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('curatorDutyIds', [$this->duty->id]));
    $duties = collect($response->inertiaProps('institutions'))->pluck('duties')->collapse()->keyBy('id');
    $holders = collect($duties[$this->duty->id]['current_or_upcoming_users'])->keyBy('pivot.id');
    $pivot = $holders[$term->id]['pivot'];

    expect($holders[$term->id]['profile_photo_focal_point'])->toBe('35% 45%')
        ->and($pivot)->toMatchArray([
            'id' => $term->id,
            'start_date' => $term->start_date->toDateString(),
            'end_date' => null,
            'via_dutiable_id' => null,
            'tenant_id' => null,
            'study_degrees' => ['BA'],
            'languages' => ['lt', 'en'],
            'study_program_note' => ['lt' => '', 'en' => 'English note'],
            'description' => ['lt' => '<p>Aprašymas</p>', 'en' => '<p>Description</p>'],
            'additional_email' => 'curator@example.com',
            'additional_photo' => '/uploads/curator.jpg',
        ])
        ->and($pivot['study_programs'])->toHaveCount(1)
        ->and($pivot['study_programs'][0]['id'])->toBe($programme->id)
        ->and($holders[$blank->id]['pivot'])->toMatchArray(['study_program_note' => null, 'description' => null])
        ->and($duties[$unmanaged->id]['current_or_upcoming_users'][0]['pivot'])->toMatchArray([
            'id' => $private->id, 'study_program_note' => ['lt' => 'Privati pastaba', 'en' => ''], 'description' => null, 'additional_email' => null,
        ]);
});

test('a study-programme-grouped duty accepts concurrent terms for the same curator when notes differ and refuses duplicates', function (): void {
    $this->duty->update(['contacts_grouping' => 'study_program']);
    $program = StudyProgram::factory()->forTenant($this->tenant)->create();
    $curator = User::factory()->create();

    asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
        'user_changes' => [
            [
                'user_id' => $curator->id,
                'action' => 'add',
                'start_date' => today()->toDateString(),
                'study_program_ids' => [$program->id],
                'study_program_note' => ['lt' => '1 grupė', 'en' => 'Group 1'],
            ],
            [
                'user_id' => $curator->id,
                'action' => 'add',
                'start_date' => today()->toDateString(),
                'study_program_ids' => [$program->id],
                'study_program_note' => ['lt' => '2 grupė', 'en' => 'Group 2'],
            ],
        ],
    ])->assertSessionHasNoErrors();

    $terms = Dutiable::query()->where('duty_id', $this->duty->id)->where('dutiable_id', $curator->id)->get();
    expect($terms)->toHaveCount(2)
        ->and($terms->map(fn (Dutiable $term) => $term->getTranslation('study_program_note', 'lt'))->sort()->values()->all())
        ->toBe(['1 grupė', '2 grupė']);

    // Adding a duplicate identical scope+note is still rejected.
    asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
        'user_changes' => [
            [
                'user_id' => $curator->id,
                'action' => 'add',
                'start_date' => today()->toDateString(),
                'study_program_ids' => [$program->id],
                'study_program_note' => ['lt' => '1 grupė', 'en' => 'Group 1'],
            ],
        ],
    ])->assertSessionHasErrors('user_id');

    // Adding a third distinct note alongside existing terms succeeds.
    asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
        'user_changes' => [
            [
                'user_id' => $curator->id,
                'action' => 'add',
                'start_date' => today()->toDateString(),
                'study_program_ids' => [$program->id],
                'study_program_note' => ['lt' => '3 grupė', 'en' => 'Group 3'],
            ],
        ],
    ])->assertSessionHasNoErrors();

    expect(Dutiable::query()->where('duty_id', $this->duty->id)->where('dutiable_id', $curator->id)->count())->toBe(3);
});

test('adding a temporary user refuses a term photo', function (): void {
    $this->dutyManagerDuty->givePermissionTo('users.create.padalinys');

    asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
        'user_changes' => [['user_id' => 'new-person', 'action' => 'add', 'photo_media' => null]],
        'new_users' => [['temp_id' => 'new-person', 'name' => 'New Member', 'email' => 'new-person@example.com']],
    ])->assertSessionHasErrors('user_changes.0.photo_media');

    $this->assertDatabaseMissing('users', ['email' => 'new-person@example.com']);
});

test('the wizard returns an empty curator list when no curator type is configured', function (): void {
    app(DutyTypeSettings::class)->fill([SystemDutyType::Curator->settingKey() => null])->save();
    app(SystemDutyTypes::class)->flush();

    asUser($this->dutyManager)->get(route('duties.updateUsersWizard'))
        ->assertInertia(fn (Assert $page) => $page->where('curatorDutyIds', []));
});

test('ending a member closes an open later term and leaves an earlier planned end alone', function (): void {
    $member = User::factory()->create();
    $running = Dutiable::factory()->forDuty($this->duty)->forUser($member)->create([
        'start_date' => today()->subYear(), 'end_date' => today()->addMonth(),
    ]);
    $next = Dutiable::factory()->forDuty($this->duty)->forUser($member)->create([
        'start_date' => today()->addMonth()->addDay(), 'end_date' => null,
    ]);
    $lastDay = today()->addMonths(3)->toDateString();

    asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), [
        'user_changes' => [['user_id' => $member->id, 'action' => 'remove', 'end_date' => $lastDay]],
    ])->assertSessionHasNoErrors();

    expect($running->refresh()->end_date->toDateString())->toBe(today()->addMonth()->toDateString())
        ->and($next->refresh()->end_date->toDateString())->toBe($lastDay);
});

test('a delegate sees private term details only for seats of tenants they may update', function (): void {
    $other = Tenant::factory()->create();
    $owner = Tenant::factory()->create();
    $shared = Duty::factory()->for(Institution::factory()->for($owner))->create();
    $shared->assignableTenants()->attach([$this->tenant->id => ['quota' => 3], $other->id => ['quota' => 3]]);
    $readerRole = Role::create(['name' => 'Wizard reader', 'guard_name' => 'web']);
    $readerRole->syncPermissions(['duties.read.padalinys']);
    $readerDuty = Duty::factory()->for(Institution::factory()->for($other))->create();
    $readerDuty->assignRole($readerRole);
    Dutiable::factory()->active()->forDuty($readerDuty)->forUser($this->dutyManager)->create();

    $own = Dutiable::factory()->active()->forDuty($shared)->create(['tenant_id' => $this->tenant->id, 'additional_email' => 'own@example.com']);
    $foreign = Dutiable::factory()->active()->forDuty($shared)->create(['tenant_id' => $other->id, 'additional_email' => 'foreign@example.com']);

    $page = asUser($this->dutyManager->fresh())->get(route('duties.updateUsersWizard'))->assertOk()->inertiaPage();
    $emails = collect($page['props']['institutions'])->pluck('duties')->collapse()->firstWhere('id', $shared->id)['current_or_upcoming_users'];

    expect(collect($emails)->pluck('pivot.additional_email', 'pivot.id')->all())->toEqual([
        $own->id => 'own@example.com', $foreign->id => null,
    ]);
});

test('batch photo validation resolves the person on each change', function (bool $newUser): void {
    Storage::fake('spatieMediaLibrary');
    $this->dutyManagerDuty->givePermissionTo('users.create.padalinys');
    $incoming = makeUser($this->tenant);
    $foreign = setPersonPhoto($this->dutyManager, 'profile_photo');
    $ref = ['id' => $foreign->id];
    $payload = $newUser ? [
        'user_changes' => [['user_id' => 'new-person', 'action' => 'add']],
        'new_users' => [['name' => 'New Member', 'temp_id' => 'new-person', 'profile_photo_media' => $ref]],
    ] : [
        'user_changes' => [['user_id' => $incoming->id, 'action' => 'add', 'photo_media' => $ref]],
    ];

    asUser($this->dutyManager)->post(route('duties.batchUpdateUsers', $this->duty), $payload)
        ->assertSessionHasErrors($newUser ? 'new_users.0.profile_photo_media.id' : 'user_changes.0.photo_media.id');
})->with([true, false]);
