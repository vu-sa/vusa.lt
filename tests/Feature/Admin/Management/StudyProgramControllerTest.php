<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    // Ensure tenants exist for testing
    if (Tenant::count() === 0) {
        Tenant::factory()->count(2)->create();
    }

    $this->tenant = Tenant::query()->first();
    $this->otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->first();

    $this->user = makeUser($this->tenant);
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $this->superAdmin = makeAdminUser();

    $this->studyProgram = StudyProgram::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => ['lt' => 'Informatikos bakalauras', 'en' => 'Computer Science Bachelor'],
        'degree' => 'BA',
    ]);
});

describe('unauthorized access', function (): void {
    test('an unusable id beside another unit\'s programme does not skip its delete check', function (): void {
        $foreign = StudyProgram::factory()->create(['tenant_id' => $this->otherTenant->id]);

        asUser($this->admin)->postJson(route('studyPrograms.mergeStudyPrograms'), [
            'target_study_program_id' => $this->studyProgram->id,
            'source_study_program_ids' => [$foreign->id, 'nera-tokio'],
        ])->assertForbidden();
    });

    test('cannot index study programs', function (): void {
        $this->actingAs($this->user);

        $response = $this->get(route('studyPrograms.index'));
        $response->assertStatus(403);
    });

    test('cannot access study program create page', function (): void {
        $this->actingAs($this->user);

        $response = $this->get(route('studyPrograms.create'));
        $response->assertStatus(403);
    });

    test('cannot store study program', function (): void {
        $this->actingAs($this->user);

        $response = $this->post(route('studyPrograms.store'), [
            'name' => ['lt' => 'Test Program', 'en' => 'Test Program'],
            'degree' => 'BA',
            'tenant_id' => $this->tenant->id,
        ]);
        $response->assertStatus(403);
    });

    test('cannot access study program edit page', function (): void {
        $this->actingAs($this->user);

        $response = $this->get(route('studyPrograms.edit', $this->studyProgram));
        $response->assertStatus(403);
    });

    test('cannot update study program', function (): void {
        $this->actingAs($this->user);

        $response = $this->put(route('studyPrograms.update', $this->studyProgram), [
            'name' => ['lt' => 'Updated Program', 'en' => 'Updated Program'],
            'degree' => 'MA',
            'tenant_id' => $this->tenant->id,
        ]);
        $response->assertStatus(403);
    });

    test('cannot delete study program', function (): void {
        $this->actingAs($this->user);

        $response = $this->delete(route('studyPrograms.destroy', $this->studyProgram));
        $response->assertStatus(403);
    });

    test('legacy merge study programs route redirects', function (): void {
        $this->actingAs($this->user);

        $response = $this->get(route('studyPrograms.merge'));
        $response->assertRedirect(route('studyPrograms.index'));
    });

    test('cannot merge study programs', function (): void {
        $this->actingAs($this->user);

        $targetProgram = StudyProgram::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->post(route('studyPrograms.merge'), [
            'target_study_program_id' => $targetProgram->id,
            'source_study_program_ids' => [$this->studyProgram->id],
        ]);
        $response->assertStatus(403);
    });
});

describe('authorized access', function (): void {
    test('can index study programs', function (): void {
        $this->actingAs($this->admin);

        $response = $this->get(route('studyPrograms.index'));
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/People/IndexStudyProgram')
            ->has('studyPrograms')
        );
    });

    test('index shows study programs from all tenants for super admin', function (): void {
        $otherProgram = StudyProgram::factory()->for(Tenant::factory())->create();

        asUserWithInertia($this->superAdmin)->get(route('studyPrograms.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('studyPrograms', fn ($rows) => collect($rows)->pluck('id')->contains($this->studyProgram->id)
                && collect($rows)->pluck('id')->contains($otherProgram->id)));
    });

    test('can access study program create page', function (): void {
        $this->actingAs($this->admin);

        $response = $this->get(route('studyPrograms.create'));
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/People/CreateStudyProgram')
        );
    });

    test('can access study program edit page', function (): void {
        $this->actingAs($this->admin);

        $response = $this->get(route('studyPrograms.edit', $this->studyProgram));
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/People/EditStudyProgram')
            ->has('studyProgram')
        );
    });

    test('can edit study program from different tenant as super admin', function (): void {
        $this->actingAs($this->superAdmin);

        $otherProgram = StudyProgram::factory()->create(['tenant_id' => $this->otherTenant->id]);

        $response = $this->get(route('studyPrograms.edit', $otherProgram));
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/People/EditStudyProgram')
            ->where('studyProgram.id', $otherProgram->id)
        );
    });

    test('can delete study program when not in use', function (): void {
        $this->actingAs($this->admin);

        $programId = $this->studyProgram->id;

        $response = $this->delete(route('studyPrograms.destroy', $this->studyProgram));
        $response->assertStatus(302);

        // Check that the study program is deleted
        $this->assertSoftDeleted('study_programs', ['id' => $programId]);
    });

    test('legacy merge study programs route redirects for an admin', function (): void {
        $this->actingAs($this->admin);

        $response = $this->get(route('studyPrograms.merge'));
        $response->assertRedirect(route('studyPrograms.index'));
    });
});

describe('validation', function (): void {
    test('store requires valid data', function (): void {
        $this->actingAs($this->admin);

        $response = $this->post(route('studyPrograms.store'), [
            'name' => '', // Invalid: empty name
            'degree' => 'INVALID', // Invalid: not in allowed values
        ]);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['name.lt', 'degree', 'tenant_id']);
    });

    test('update requires valid data', function (): void {
        $this->actingAs($this->admin);

        $response = $this->put(route('studyPrograms.update', $this->studyProgram), [
            'name' => '', // Invalid: empty name
            'degree' => 'INVALID', // Invalid: not in allowed values
        ]);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['name.lt', 'degree', 'tenant_id']);
    });

    test('store creates study program with valid data', function (): void {
        $this->actingAs($this->admin);

        $data = [
            'name' => ['lt' => 'Naujas kursas', 'en' => 'New Course'],
            'languages' => ['en', 'lt'],
            'degree' => 'BA',
            'tenant_id' => $this->tenant->id,
        ];

        $response = $this->post(route('studyPrograms.store'), $data);
        $response->assertStatus(302);

        $this->assertDatabaseHas('study_programs', [
            'degree' => 'BA',
            'tenant_id' => $this->tenant->id,
        ]);

        $created = StudyProgram::where('name->lt', $data['name']['lt'])->sole();
        $response->assertRedirectToRoute('studyPrograms.edit', $created)->assertSessionHas('success');
        expect($created->toArray()['languages'])->toBe(['lt', 'en']);
        asUser($this->admin)->get(route('studyPrograms.edit', $created))->assertOk();
    });

    test('update modifies study program with valid data', function (): void {
        $this->studyProgram->update(['languages' => ['en']]);
        $this->actingAs($this->admin);

        $data = [
            'name' => ['lt' => 'Atnaujintas kursas', 'en' => 'Updated Course'],
            'languages' => [],
            'degree' => 'MA',
            'tenant_id' => $this->tenant->id,
        ];

        $response = $this->put(route('studyPrograms.update', $this->studyProgram), $data);
        $response->assertStatus(302);

        $this->studyProgram->refresh();
        expect($this->studyProgram->getRawOriginal('languages'))->toBeNull()
            ->and($this->studyProgram->degree)->toBe('MA')
            ->and($this->studyProgram->getTranslation('name', 'lt'))->toBe('Atnaujintas kursas');
    });

    test('cannot delete study program when in use by dutiables', function (): void {
        Dutiable::factory()->create(['study_program_ids' => [$this->studyProgram->id]]);

        asUser($this->admin)->delete(route('studyPrograms.destroy', $this->studyProgram))
            ->assertRedirect()->assertSessionHas('error');
        $this->assertNotSoftDeleted($this->studyProgram);
    });

    test('an uncoded name must be unique within its tenant and degree', function (): void {
        $payload = [
            'name' => $this->studyProgram->getTranslations('name'),
            'degree' => $this->studyProgram->degree,
            'tenant_id' => $this->tenant->id,
        ];

        asUser($this->admin)->post(route('studyPrograms.store'), $payload)->assertSessionHasErrors('name.lt');
        $this->post(route('studyPrograms.store'), array_replace($payload, ['degree' => 'MA']))->assertSessionHasNoErrors();
        $this->post(route('studyPrograms.store'), $payload + ['state_code' => '  6121cx004  '])->assertSessionHasNoErrors();
        expect(StudyProgram::where('state_code', '6121CX004')->exists())->toBeTrue();
    });

    test('study program handles special characters in name', function (): void {
        $this->actingAs($this->admin);

        $data = [
            'name' => ['lt' => 'Kursas su "kabutėmis" & simboliais', 'en' => 'Course with "quotes" & symbols'],
            'degree' => 'BA',
            'tenant_id' => $this->tenant->id,
        ];

        $response = $this->post(route('studyPrograms.store'), $data);
        $response->assertStatus(302);

        $this->assertDatabaseHas('study_programs', [
            'degree' => 'BA',
            'tenant_id' => $this->tenant->id,
        ]);
    });

});

describe('merge functionality', function (): void {
    test('rejects an array in a scalar study program merge id', function (bool $targetIsArray, string $field): void {
        $target = StudyProgram::factory()->for($this->tenant)->create();
        $source = StudyProgram::factory()->for($this->tenant)->create();

        asUser($this->admin)->postJson(route('studyPrograms.merge'), [
            'target_study_program_id' => $targetIsArray ? [$target->id] : $target->id,
            'source_study_program_ids' => $targetIsArray ? [$source->id] : [[$source->id]],
        ])->assertUnprocessable()->assertJsonValidationErrors($field);
    })->with([
        'target id' => [true, 'target_study_program_id'],
        'source id' => [false, 'source_study_program_ids.0'],
    ]);

    test('rejects duplicate source study program ids without deleting the source', function (): void {
        $this->actingAs($this->admin);

        $targetProgram = StudyProgram::factory()->create(['tenant_id' => $this->tenant->id]);
        $sourceProgram = StudyProgram::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->post(route('studyPrograms.merge'), [
            'target_study_program_id' => $targetProgram->id,
            'source_study_program_ids' => [$sourceProgram->id, $sourceProgram->id],
        ])->assertSessionHasErrors('source_study_program_ids.1');

        expect($sourceProgram->fresh()->trashed())->toBeFalse();
    });

    test('can merge study programs successfully', function (): void {
        $this->actingAs($this->admin);

        $targetProgram = StudyProgram::factory()->create(['tenant_id' => $this->tenant->id]);
        $sourceProgram = StudyProgram::factory()->create(['tenant_id' => $this->tenant->id]);

        // Create dutiable for source program to test migration
        $dutiable = Dutiable::factory()->create([
            'study_program_ids' => [$sourceProgram->id],
        ]);

        $originalSourceId = $sourceProgram->id;

        $response = $this->post(route('studyPrograms.merge'), [
            'target_study_program_id' => $targetProgram->id,
            'source_study_program_ids' => [$sourceProgram->id],
        ]);
        $response->assertStatus(302);

        // Check if merge operation was successful by verifying the redirect
        $response->assertRedirect();

        // Verify source program was deleted (main goal of merge operation)
        $this->assertSoftDeleted('study_programs', ['id' => $originalSourceId]);

        // Verify dutiable was migrated to target program
        $dutiable->refresh();
        expect($dutiable->studyPrograms->modelKeys())->toBe([$targetProgram->id]);
    });

    test('cannot merge study programs with invalid data', function (): void {
        $this->actingAs($this->admin);

        $response = $this->post(route('studyPrograms.merge'), [
            'target_study_program_id' => 'invalid',
            'source_study_program_ids' => [],
        ]);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['target_study_program_id', 'source_study_program_ids']);
    });

    test('cannot include target study program in source list', function (): void {
        $this->actingAs($this->admin);

        $response = $this->post(route('studyPrograms.merge'), [
            'target_study_program_id' => $this->studyProgram->id,
            'source_study_program_ids' => [$this->studyProgram->id], // Target same as source
        ]);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['source_study_program_ids.0']);
    });
});

describe('client-side collection', function (): void {
    test('sends every study program so the browser can search, filter and page them', function (): void {
        $this->actingAs($this->admin);

        StudyProgram::factory()->count(20)->create(['tenant_id' => $this->tenant->id]);

        $response = $this->get(route('studyPrograms.index', ['search' => 'nieko', 'per_page' => 5]));
        $response->assertStatus(200);

        expect($response->viewData('page')['props']['studyPrograms'])
            ->toHaveCount(StudyProgram::query()->count());
    });

    test('the trash view sends only soft-deleted programs', function (): void {
        $this->actingAs($this->admin);

        $trashed = StudyProgram::factory()->create(['tenant_id' => $this->tenant->id]);
        $trashed->delete();

        $programs = collect($this->get(route('studyPrograms.index', ['showDeleted' => 'true']))
            ->assertStatus(200)
            ->viewData('page')['props']['studyPrograms']);

        expect($programs->pluck('id'))->toContain($trashed->id)
            ->and($programs->every(fn (array $program): bool => $program['deleted_at'] !== null))->toBeTrue();
    });
});

test('programme language lists are validated on both writes', function (mixed $languages, string $error): void {
    $payload = [
        'name' => ['lt' => 'Kalbų programa', 'en' => 'Language programme'],
        'degree' => 'BA',
        'tenant_id' => $this->tenant->id,
        'languages' => $languages,
    ];

    asUser($this->admin)->post(route('studyPrograms.store'), $payload)->assertSessionHasErrors($error);
    $this->put(route('studyPrograms.update', $this->studyProgram), $payload)->assertSessionHasErrors($error);
})->with([
    'scalar' => ['en', 'languages'],
    'unknown language' => [['fr'], 'languages.0'],
    'duplicate' => [['en', 'en'], 'languages.1'],
]);

test('merging programmes preserves the effective languages of every term', function (?array $sourceLanguages, ?array $targetLanguages, ?array $override): void {
    $source = StudyProgram::factory()->for($this->tenant)->create(['languages' => $sourceLanguages]);
    $target = StudyProgram::factory()->for($this->tenant)->create(['languages' => $targetLanguages]);
    $term = Dutiable::factory()->create(['study_program_ids' => [$source->id]]);
    $explicitTerm = Dutiable::factory()->create(['study_program_ids' => [$source->id], 'languages' => ['en']]);
    $updatedAt = $term->getRawOriginal('updated_at');

    asUser($this->admin)->post(route('studyPrograms.merge'), [
        'target_study_program_id' => $target->id,
        'source_study_program_ids' => [$source->id],
    ])->assertSessionHasNoErrors();

    $term->refresh()->load('studyPrograms');
    expect($term->studyPrograms->modelKeys())->toBe([$target->id])
        ->and($term->getRawOriginal('updated_at'))->toBe($updatedAt)
        ->and($term->toArray()['languages'])->toBe($override)
        ->and($term->effectiveLanguages())->toBe($sourceLanguages ?? ['lt'])
        ->and($explicitTerm->fresh()->toArray()['languages'])->toBe(['en']);
})->with([
    'English source, unspecified target' => [['en'], null, ['en']],
    'unspecified source, English target' => [null, ['en'], ['lt']],
    'unspecified source, Lithuanian target' => [null, ['lt'], null],
]);

test('state codes remain reserved in the bin and updating a retired record preserves its retirement date', function (): void {
    $reserved = StudyProgram::factory()->withStateCode('6121CX004')->create();
    $reserved->delete();
    $payload = [
        'name' => ['lt' => 'Bandomoji programa'],
        'degree' => 'BA',
        'tenant_id' => $this->tenant->id,
        'state_code' => '6121CX004',
    ];

    asUser($this->admin)->post(route('studyPrograms.store'), $payload)->assertSessionHasErrors('state_code');

    $retiredAt = now()->subMonth()->startOfSecond();
    $this->studyProgram->update(['retired_at' => $retiredAt]);
    $this->put(route('studyPrograms.update', $this->studyProgram),
        array_replace($payload, ['state_code' => null, 'is_offered' => false]),
    )->assertSessionHasNoErrors();

    expect($this->studyProgram->refresh()->retired_at->equalTo($retiredAt))->toBeTrue();
});

test('manual merge transfers a lone code and refuses different codes', function (): void {
    $target = StudyProgram::factory()->forTenant($this->tenant)->create();
    $source = StudyProgram::factory()->forTenant($this->tenant)->withStateCode('6121CX004')->create();
    $other = StudyProgram::factory()->forTenant($this->tenant)->withStateCode('6121CX005')->create();

    asUser($this->admin)->post(route('studyPrograms.merge'), [
        'target_study_program_id' => $target->id,
        'source_study_program_ids' => [$source->id],
    ])->assertSessionHasNoErrors();
    expect($target->refresh()->state_code)->toBe('6121CX004')
        ->and($source->refresh()->state_code)->toBeNull();
    $this->assertSoftDeleted($source);

    $this->post(route('studyPrograms.merge'), [
        'target_study_program_id' => $target->id,
        'source_study_program_ids' => [$other->id],
    ])->assertSessionHasErrors('source_study_program_ids');
    $this->assertNotSoftDeleted($other);
    expect($other->refresh()->state_code)->toBe('6121CX005');
});

test('merging keeps the first target position and preserves the languages of the whole term', function (): void {
    $source = StudyProgram::factory()->for($this->tenant)->create(['languages' => ['lt', 'other']]);
    $target = StudyProgram::factory()->for($this->tenant)->create(['languages' => ['en']]);
    $other = StudyProgram::factory()->for($this->tenant)->create(['languages' => ['en']]);
    $term = Dutiable::factory()->create([
        'study_program_ids' => [$source->id, $other->id, $target->id],
        'updated_at' => '2024-01-02 03:04:05',
    ]);

    asUser($this->admin)->post(route('studyPrograms.merge'), [
        'target_study_program_id' => $target->id,
        'source_study_program_ids' => [$source->id],
    ])->assertSessionHasNoErrors();

    expect($term->refresh()->studyPrograms->modelKeys())->toBe([$target->id, $other->id])
        ->and($term->toArray()['languages'])->toBe(['lt', 'en'])
        ->and($term->getRawOriginal('updated_at'))->toBe('2024-01-02 03:04:05');
});

test('the edit page lists where the programme is used and only counts duties the viewer cannot open', function (): void {
    $term = function (Tenant $tenant, array $attributes): Dutiable {
        $duty = Duty::factory()->for(Institution::factory()->for($tenant))->create();

        return Dutiable::factory()->create([
            'duty_id' => $duty->id, 'dutiable_id' => User::factory()->create()->id,
            'study_program_ids' => [$this->studyProgram->id], ...$attributes,
        ]);
    };
    $ended = $term($this->tenant, ['start_date' => '2020-01-01', 'end_date' => '2021-01-01']);
    $current = $term($this->tenant, ['start_date' => '2024-01-01', 'end_date' => null]);
    $term($this->otherTenant, ['start_date' => '2024-01-01', 'end_date' => null]);
    $ended->user->delete();

    asUser($this->admin)->get(route('studyPrograms.edit', $this->studyProgram))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('usage.terms', 2)
            ->where('usage.hidden_count', 1)
            ->where('usage.terms.0.id', $current->id)
            ->where('usage.terms.0.duty.id', $current->duty_id)
            ->where('usage.terms.0.person.id', $current->dutiable_id)
            ->where('usage.terms.1.id', $ended->id)
            ->where('usage.terms.1.person.id', null)
            ->whereType('usage.terms.1.person.name', 'string'));

    asUser($this->superAdmin)->get(route('studyPrograms.edit', $this->studyProgram))
        ->assertInertia(fn (Assert $page) => $page->has('usage.terms', 3)->where('usage.hidden_count', 0));
});
