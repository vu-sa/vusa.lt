<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Problem;
use App\Models\ProblemCategory;
use App\Models\Role;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    [$this->tenant, $this->otherTenant] = Tenant::query()->inRandomOrder()->take(2)->get();

    $this->user = makeUser($this->tenant);
    $this->coordinator = makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $this->tenant);
    $this->admin = makeAdminUser($this->tenant);

    $this->problem = Problem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'created_by' => $this->coordinator->id,
    ]);

    $this->otherTenantProblem = Problem::factory()->create([
        'tenant_id' => $this->otherTenant->id,
    ]);
});

describe('member without a role', function (): void {
    // Problems are a shared knowledge base (BaselineAccess): reading needs no role.
    test('browses every padalinys\' problems', function (): void {
        asUserWithInertia($this->user)->get(route('problems.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('data', fn ($data) => collect($data)->pluck('id')->contains($this->otherTenantProblem->id)));
    });

    test('cannot create a problem', function (): void {
        asUser($this->user)->get(route('problems.create'))->assertForbidden();
    });

    test('sees the people on a problem by name and photo only', function (): void {
        $this->problem->update(['responsible_user_id' => $this->admin->id]);
        $person = fn (Assert $user) => $user->whereType('id', 'string')->whereType('name', 'string')->whereType('profile_photo_path', 'string|null');

        asUserWithInertia($this->user)->get(route('problems.show', $this->problem))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('problem.created_by', $person)
                ->has('problem.responsible_user', $person));

        asUserWithInertia($this->user)->get(route('problems.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('data', fn ($data) => collect($data)->every(
                    fn ($row) => collect([$row['created_by'] ?? null, $row['responsible_user'] ?? null])->filter()
                        ->every(fn ($user) => array_keys($user) === ['id', 'name', 'profile_photo_path'])
                )));
    });
});

describe('authorized access', function (): void {
    test('can access problem index', function (): void {
        asUserWithInertia($this->coordinator)->get(route('problems.index'))->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Problems/IndexProblem')
                ->has('data')
                ->has('categories')
                ->has('institutions')
            );
    });

    test('can access show page without exposing activitiesAsSubject via Inertia props', function (): void {
        // Activity history is now served on demand through the paginated
        // admin API (see ActivityLogApiControllerTest), not eager-loaded into
        // the show page -- assert it stays out of the Inertia payload.
        $this->problem->update(['status' => 'resolved']);

        asUserWithInertia($this->coordinator)
            ->get(route('problems.show', $this->problem))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Problems/ShowProblem')
                ->missing('problem.activities_as_subject')
            );
    });

    test('problem forms only preload selected institutions', function (): void {
        $selected = Institution::factory()->create(['tenant_id' => $this->tenant->id]);
        Institution::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->problem->institutions()->attach($selected);

        asUserWithInertia($this->coordinator)->get(route('problems.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Problems/CreateProblem')
                ->where('institutions', []));

        asUserWithInertia($this->coordinator)->get(route('problems.edit', $this->problem))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Problems/EditProblem')
                ->has('institutions', 1)
                ->where('institutions.0.id', $selected->id));
    });

    test('can filter problems by tenant', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('problems.index', ['filters' => json_encode(['tenant.id' => [$this->tenant->id]])]))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Problems/IndexProblem')
                ->where('data', fn ($data) => collect($data)->isNotEmpty()
                    && collect($data)->every(fn ($problem) => $problem['tenant_id'] === $this->tenant->id))
            );
    });

    test('can filter problems by creator', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('problems.index', ['filters' => json_encode(['created_by' => [$this->coordinator->id]])]))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Problems/IndexProblem')
                ->where('data', fn ($data) => collect($data)->isNotEmpty()
                    && collect($data)->every(fn ($problem) => $problem['created_by']['id'] === $this->coordinator->id))
            );
    });
});

test('problem activity loads its discussion and accepts comments', function (): void {
    $indexUrl = route('api.v1.admin.comments.index', [
        'commentableType' => 'problem',
        'commentableId' => $this->problem->id,
    ]);

    asUser($this->coordinator)->getJson($indexUrl)
        ->assertOk()
        ->assertJsonCount(0, 'data');

    asUser($this->coordinator)->getJson(route('api.v1.admin.comments.mentionables', [
        'commentableType' => 'problem',
        'commentableId' => $this->problem->id,
    ]))->assertOk();

    asUser($this->coordinator)->postJson(route('api.v1.admin.comments.store', [
        'commentableType' => 'problem',
        'commentableId' => $this->problem->id,
    ]), ['body' => '<p>Follow-up</p>'])
        ->assertCreated()
        ->assertJsonPath('data.body', '<p>Follow-up</p>');

    expect($this->problem->comments()->count())->toBe(1);

    asUser($this->coordinator)->getJson($indexUrl)
        ->assertOk()
        ->assertJsonPath('data.0.body', '<p>Follow-up</p>');
});

describe('tenant isolation', function (): void {
    test('a coordinator reads other padaliniai problems but narrows them with the padalinys filter', function (): void {
        asUserWithInertia($this->coordinator)
            ->get(route('problems.index', ['filters' => json_encode(['tenant.id' => [$this->otherTenant->id]])]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('data', fn ($data) => collect($data)->pluck('id')->all() === [$this->otherTenantProblem->id]));
    });

    test('cannot store a problem for another tenant', function (): void {
        asUser($this->coordinator)->post(route('problems.store'), [
            'title' => ['lt' => 'Svetima problema', 'en' => 'Foreign problem'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'tenant_id' => $this->otherTenant->id,
            'occurred_at' => now()->subDay()->toDateString(),
            'status' => 'open',
        ])->assertSessionHasErrors('tenant_id');

        expect(Problem::query()->whereJsonContainsLocale('title', 'lt', 'Svetima problema')->exists())->toBeFalse();
    });

    test('cannot move an existing problem to another tenant', function (): void {
        asUser($this->coordinator)->patch(route('problems.update', $this->problem->id), [
            'title' => ['lt' => 'Problema', 'en' => 'Problem'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'tenant_id' => $this->otherTenant->id,
            'occurred_at' => now()->subDay()->toDateString(),
            'status' => 'open',
        ])->assertSessionHasErrors('tenant_id');

        expect($this->problem->fresh()->tenant_id)->toBe($this->tenant->id);
    });

    test('can store a problem for its own tenant', function (): void {
        asUser($this->coordinator)->post(route('problems.store'), [
            'title' => ['lt' => 'Sava problema', 'en' => 'Own problem'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'tenant_id' => $this->tenant->id,
            'occurred_at' => now()->subDay()->toDateString(),
            'status' => 'open',
        ])->assertSessionHasNoErrors();
    });
});

describe('html sanitization', function (): void {
    /**
     * Problems are readable by every authenticated user while only tenant staff
     * may write them, and ShowProblem renders these fields with `v-html`. Script
     * stored here would otherwise execute in a super admin's browser.
     */
    test('strips script from tiptap fields when storing', function (): void {
        $response = asUser($this->coordinator)->post(route('problems.store'), [
            'title' => ['lt' => 'Problema', 'en' => 'Problem'],
            'description' => [
                'lt' => '<p>Geras tekstas</p><script>alert(1)</script>',
                'en' => '<p>Good text</p><img src=x onerror="alert(1)">',
            ],
            'steps_taken' => ['lt' => '<p>Bandyta</p><script>alert(2)</script>'],
            'solution' => ['lt' => '<p>Spręsta</p><a href="javascript:alert(3)">x</a>'],
            'tenant_id' => $this->tenant->id,
            'occurred_at' => now()->subDay()->toDateString(),
            'status' => 'open',
        ])->assertSessionHasNoErrors();

        $problem = Problem::query()->whereJsonContainsLocale('title', 'lt', 'Problema')->sole();

        expect($problem->getTranslation('description', 'lt'))
            ->toContain('Geras tekstas')
            ->not->toContain('<script')
            ->and($problem->getTranslation('description', 'en'))->toContain('Good text')->not->toContain('onerror')
            ->and($problem->getTranslation('steps_taken', 'lt'))->not->toContain('<script')
            ->and($problem->getTranslation('solution', 'lt'))->not->toContain('javascript:');

        $response->assertRedirectToRoute('problems.show', $problem)->assertSessionHas('success');
        asUser($this->coordinator)->get(route('problems.show', $problem))->assertOk();
    });

    test('sanitizes on every write path, not just the controller', function (): void {
        $problem = Problem::factory()->create([
            'tenant_id' => $this->tenant->id,
            'description' => ['lt' => '<p>ok</p><script>alert(1)</script>'],
        ]);

        expect($problem->fresh()->getTranslation('description', 'lt'))->not->toContain('<script');

        $problem->update(['description' => ['lt' => '<img src=x onerror="alert(1)">']]);

        expect($problem->fresh()->getTranslation('description', 'lt'))->not->toContain('onerror');
    });

    test('keeps legitimate rich formatting', function (): void {
        $problem = Problem::factory()->create([
            'tenant_id' => $this->tenant->id,
            'description' => ['lt' => '<h2 id="a">Antraštė</h2><p><strong>Svarbu</strong></p><img src="/uploads/a.png" alt="A">'],
        ]);

        expect($problem->fresh()->getTranslation('description', 'lt'))
            ->toContain('<h2 id="a">Antraštė</h2>')
            ->toContain('<strong>Svarbu</strong>')
            ->toContain('src="/uploads/a.png"');
    });
});

describe('editing from the list', function (): void {
    test('rolls back problem attributes and categories when the institution write fails', function (): void {
        $problem = $this->problem->refresh();
        $originalCategory = ProblemCategory::factory()->create();
        $newCategory = ProblemCategory::factory()->create();
        $institution = Institution::factory()->for($this->tenant)->create();
        $problem->categories()->attach($originalCategory);
        $institutionPivot = $problem->institutions()->getTable();

        DB::listen(function (QueryExecuted $query) use ($institutionPivot): void {
            if (str_starts_with($query->sql, 'insert') && str_contains($query->sql, $institutionPivot)) {
                throw new RuntimeException('Institution write failed.');
            }
        });
        $this->withoutExceptionHandling();

        expect(fn () => asUser($this->coordinator)->patch(route('problems.update', $problem), [
            'title' => ['lt' => 'Pakeista problema', 'en' => 'Changed problem'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'tenant_id' => $this->tenant->id,
            'occurred_at' => now()->subWeek()->toDateString(),
            'status' => 'in_progress',
            'categories' => [$newCategory->id],
            'institutions' => [$institution->id],
        ]))->toThrow(RuntimeException::class, 'Institution write failed.')
            ->and($problem->fresh()->getAttributes())->toEqual($problem->getAttributes())
            ->and($problem->categories()->pluck('problem_categories.id')->all())->toBe([$originalCategory->id])
            ->and($problem->institutions()->exists())->toBeFalse();
    });

    // `problems.update.padalinys` is tenant-scoped, so the list asks per row instead of `auth.can`.
    test('offers edit only on problems the reader may edit', function (): void {
        $canUpdate = fn ($items) => collect($items)->mapWithKeys(fn ($item) => [$item['id'] => $item['can_update']]);

        asUserWithInertia($this->coordinator)->get(route('problems.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('data', fn ($data) => $canUpdate($data)[$this->problem->id] === true
                && $canUpdate($data)[$this->otherTenantProblem->id] === false));

        $items = asUser($this->coordinator)->getJson(route('api.v1.admin.problems.index'))->assertOk()->json('data.items');

        expect($canUpdate($items)[$this->problem->id])->toBeTrue()
            ->and($canUpdate($items)[$this->otherTenantProblem->id])->toBeFalse();
    });

    test('narrows the list to problems assigned to a person', function (): void {
        $this->problem->update(['responsible_user_id' => $this->coordinator->id]);

        asUserWithInertia($this->coordinator)
            ->get(route('problems.index', ['filters' => json_encode(['responsible_user_id' => [$this->coordinator->id]])]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('data', fn ($data) => collect($data)->pluck('id')->all() === [$this->problem->id]));
    });
});

describe('status and resolved date', function (): void {
    test('marking a problem resolved stamps the date and reopening clears it', function (): void {
        asUser($this->coordinator)->patch(route('problems.updateStatus', $this->problem), ['status' => 'resolved'])->assertRedirect();

        expect($this->problem->fresh()->resolved_at?->toDateString())->toBe(now()->toDateString())
            ->and($this->problem->fresh()->isResolved())->toBeTrue();

        asUser($this->coordinator)->patch(route('problems.updateStatus', $this->problem), ['status' => 'in_progress'])->assertRedirect();

        expect($this->problem->fresh()->resolved_at)->toBeNull();
    });

    test('the form keeps the resolved date in step with the status', function (): void {
        $payload = [
            'title' => ['lt' => 'Problema', 'en' => 'Problem'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'tenant_id' => $this->tenant->id,
            'occurred_at' => now()->subWeek()->toDateString(),
        ];

        asUser($this->coordinator)->patch(route('problems.update', $this->problem), [...$payload, 'status' => 'resolved'])
            ->assertSessionHasNoErrors();

        expect($this->problem->fresh()->resolved_at)->not->toBeNull();

        asUser($this->coordinator)->patch(route('problems.update', $this->problem), [
            ...$payload,
            'status' => 'open',
            'resolved_at' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        expect($this->problem->fresh()->resolved_at)->toBeNull();
    });

    test('rejects a resolved date before the problem occurred', function (): void {
        asUser($this->coordinator)->patch(route('problems.update', $this->problem), [
            'title' => ['lt' => 'Problema', 'en' => 'Problem'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'tenant_id' => $this->tenant->id,
            'occurred_at' => now()->toDateString(),
            'resolved_at' => now()->subWeek()->toDateString(),
            'status' => 'resolved',
        ])->assertSessionHasErrors('resolved_at');
    });

    test('another padalinys cannot change the status', function (): void {
        asUser($this->coordinator)->patch(route('problems.updateStatus', $this->otherTenantProblem), ['status' => 'resolved'])
            ->assertForbidden();

        expect($this->otherTenantProblem->fresh()->status)->toBe('open');
    });
});

describe('creating', function (): void {
    test('records the author as its creator', function (): void {
        asUser($this->coordinator)->post(route('problems.store'), [
            'title' => ['lt' => 'Autoriaus problema', 'en' => 'Author problem'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'tenant_id' => $this->tenant->id,
            'occurred_at' => now()->toDateString(),
            'status' => 'open',
        ])->assertSessionHasNoErrors();

        expect(Problem::query()->whereJsonContainsLocale('title', 'lt', 'Autoriaus problema')->sole()->created_by)
            ->toBe($this->coordinator->id);
    });

    test('cannot link another padalinys\' institution', function (): void {
        $foreign = Institution::factory()->create(['tenant_id' => $this->otherTenant->id]);

        asUser($this->coordinator)->post(route('problems.store'), [
            'title' => ['lt' => 'Problema', 'en' => 'Problem'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'tenant_id' => $this->tenant->id,
            'occurred_at' => now()->toDateString(),
            'status' => 'open',
            'institutions' => [$foreign->id],
        ])->assertSessionHasErrors('institutions.0');
    });

    test('opened from an institution, starts in its padalinys and already linked to it', function (): void {
        $institution = Institution::factory()->create(['tenant_id' => $this->tenant->id]);
        $foreign = Institution::factory()->create(['tenant_id' => $this->otherTenant->id]);

        asUserWithInertia($this->coordinator)->get(route('problems.create', ['institution' => $institution->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('problem.tenant_id', $this->tenant->id)
                ->where('problem.institutions', [$institution->id])
                ->where('institutions.0.id', $institution->id));

        // An institution the user may not write problems for prefills nothing.
        asUserWithInertia($this->coordinator)->get(route('problems.create', ['institution' => $foreign->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('problem', null)->where('institutions', []));
    });
});

describe('deleting', function (): void {
    test('a representative cannot delete, a coordinator deletes and restores in their padalinys only', function (): void {
        $representative = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $this->tenant);

        asUser($representative)->delete(route('problems.destroy', $this->problem))->assertForbidden();
        asUser($this->coordinator)->delete(route('problems.destroy', $this->otherTenantProblem))->assertForbidden();

        asUser($this->coordinator)->delete(route('problems.destroy', $this->problem))->assertRedirect();
        expect($this->problem->fresh()->trashed())->toBeTrue();

        asUser($this->coordinator)->patch(route('problems.restore', $this->problem))->assertRedirect();
        expect($this->problem->fresh()->trashed())->toBeFalse();
    });

    test('the student representative coordinator cannot permanently delete a problem', function (): void {
        $this->problem->delete();

        asUser($this->coordinator)->delete(route('problems.forceDelete', $this->problem))->assertForbidden();

        expect(Problem::withTrashed()->find($this->problem->id))->not->toBeNull();
    });

    test('scopes trashed problems, deletedCount and per-row trash abilities to delete or forceDelete tenants while keeping live problems visible', function (): void {
        $thirdTenant = Tenant::factory()->create();
        $thirdProblem = Problem::factory()->create(['tenant_id' => $thirdTenant->id]);
        $liveOther = Problem::factory()->create(['tenant_id' => $this->otherTenant->id]);

        $this->problem->delete();
        $this->otherTenantProblem->delete();
        $thirdProblem->delete();

        asUserWithInertia($this->user)->get(route('problems.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('deletedCount', 0)
                ->where('data', fn ($data) => collect($data)->pluck('id')->contains($liveOther->id)));

        asUserWithInertia($this->user)->get(route('problems.index', ['showDeleted' => 'true']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('deletedCount', 0)->has('data', 0));

        asUser($this->user)->getJson(route('api.v1.admin.problems.index', ['showDeleted' => 'true']))
            ->assertOk()
            ->assertJsonCount(0, 'data.items');

        asUserWithInertia($this->coordinator)->get(route('problems.index', ['showDeleted' => 'true']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('deletedCount', 1)
                ->has('data', 1)
                ->where('data.0.id', $this->problem->id)
                ->where('data.0.can_restore', true)
                ->where('data.0.can_force_delete', false));

        asUser($this->coordinator)->getJson(route('api.v1.admin.problems.index', ['showDeleted' => 'true']))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $this->problem->id)
            ->assertJsonPath('data.items.0.can_restore', true)
            ->assertJsonPath('data.items.0.can_force_delete', false);

        $deleteRole = Role::findOrCreate('Problemų trynėjas', 'web')->givePermissionTo('problems.delete.padalinys');
        $forceDeleteRole = Role::findOrCreate('Problemų šalintojas', 'web')->givePermissionTo('problems.forceDelete.padalinys');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $splitUser = makeTenantUserWithRole($deleteRole->name, $this->tenant);
        $otherDuty = Duty::factory()->for(Institution::factory()->for($this->otherTenant))->create();
        $otherDuty->assignRole($forceDeleteRole);
        $splitUser->duties()->attach($otherDuty, ['start_date' => today()->subDay()]);

        asUserWithInertia($splitUser)->get(route('problems.index', ['showDeleted' => 'true']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('deletedCount', 2)
                ->where('data', function ($rows): bool {
                    $byId = collect($rows)->keyBy('id');

                    return $byId->count() === 2
                        && $byId[$this->problem->id]['can_restore'] === true
                        && $byId[$this->problem->id]['can_force_delete'] === false
                        && $byId[$this->otherTenantProblem->id]['can_restore'] === false
                        && $byId[$this->otherTenantProblem->id]['can_force_delete'] === true;
                }));

        $apiItems = collect(asUser($splitUser)->getJson(route('api.v1.admin.problems.index', ['showDeleted' => 'true']))
            ->assertOk()
            ->json('data.items'))
            ->keyBy('id');

        expect($apiItems->keys()->all())->toEqualCanonicalizing([$this->problem->id, $this->otherTenantProblem->id])
            ->and($apiItems[$this->problem->id]['can_restore'])->toBeTrue()
            ->and($apiItems[$this->problem->id]['can_force_delete'])->toBeFalse()
            ->and($apiItems[$this->otherTenantProblem->id]['can_restore'])->toBeFalse()
            ->and($apiItems[$this->otherTenantProblem->id]['can_force_delete'])->toBeTrue();
    });
});
