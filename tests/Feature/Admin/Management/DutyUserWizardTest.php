<?php

use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\User;
use App\Support\MorphMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();

    // Create role if it doesn't exist and sync permissions (replaces existing permissions)
    $role = Role::firstOrCreate(['name' => 'Komunikacijos koordinatorius', 'guard_name' => 'web']);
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
    $this->dutyManagerDuty->assignRole('Komunikacijos koordinatorius');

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
            // Lazy-loaded data (NOT present on initial load, loaded via partial reload)
            ->missing('studyPrograms')
            ->missing('users')
            ->missing('dutyTypes')
        );
    });

    test('wizard loads study programs and attachable duty types on request', function (): void {
        $program = StudyProgram::factory()->for($this->tenant)->create(['languages' => ['en']]);
        $type = DutyType::factory()->create();
        $this->dutyManager->givePermissionTo('roles.update.*');

        asUserWithInertia($this->dutyManager)->get(route('duties.updateUsersWizard'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->missing('users')
            ->missing('studyPrograms')
            ->missing('dutyTypes')
            ->reloadOnly(['studyPrograms', 'dutyTypes'], fn (Assert $partial) => $partial
                ->where('studyPrograms', fn ($rows) => collect($rows)->firstWhere('id', $program->id)['languages'] === ['en'])
                ->where('dutyTypes', fn ($rows) => collect($rows)->pluck('id')->contains($type->id))
                ->missing('users')));
    });

    test('wizard retains the retired programme of a listed duty holder', function (): void {
        $assigned = StudyProgram::factory()->forTenant($this->tenant)->retired()->create();
        $unassigned = StudyProgram::factory()->forTenant($this->tenant)->retired()->create();
        $this->duty->update(['is_active' => true]);
        Dutiable::factory()->active()->forDuty($this->duty)->withStudyProgram($assigned)->create();

        asUserWithInertia($this->dutyManager)->get(route('duties.updateUsersWizard'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->reloadOnly('studyPrograms', fn (Assert $partial) => $partial
                ->where('studyPrograms', function ($programs) use ($assigned, $unassigned): bool {
                    $ids = collect($programs)->pluck('id');

                    return $ids->contains($assigned->id) && ! $ids->contains($unassigned->id);
                })));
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

        expect($term->refresh()->studyPrograms->modelKeys())->toBe([])
            ->and($term->studyDegreeValues())->toBe([]);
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
