<?php

use App\Enums\TenantType;
use App\Models\Content;
use App\Models\Institution;
use App\Models\Problem;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::factory()->create();
});

describe('unauthorized access', function (): void {
    beforeEach(function (): void {
        $this->user = makeUser($this->tenant);
    });

    test('cannot index tenants', function (): void {
        asUser($this->user)->get(route('tenants.index'))->assertStatus(403);
    });

    test('cannot open the create and edit pages', function (): void {
        asUser($this->user)->get(route('tenants.create'))->assertStatus(403);
        asUser($this->user)->get(route('tenants.edit', $this->tenant))->assertStatus(403);
    });

    test('cannot store tenant', function (): void {
        asUser($this->user)->post(route('tenants.store'), [
            'fullname' => 'Test Tenant Full Name',
            'shortname' => 'Test',
            'type' => 'pagrindinis',
            'alias' => 'test-tenant',
        ])->assertStatus(403);
    });

    test('cannot update tenant', function (): void {
        $tenant = Tenant::factory()->create();

        asUser($this->user)->put(route('tenants.update', $tenant), [
            'fullname' => 'Updated Tenant Full Name',
            'shortname' => 'Updated',
            'type' => 'pagrindinis',
            'alias' => 'updated-tenant',
        ])->assertStatus(403);
    });

    test('cannot delete tenant', function (): void {
        $tenant = Tenant::factory()->create();

        asUser($this->user)->delete(route('tenants.destroy', $tenant))->assertStatus(403);
    });
});

describe('authorized access', function (): void {
    beforeEach(function (): void {
        $this->admin = makeAdminUser($this->tenant);
    });

    test('can index tenants', function (): void {
        Tenant::factory()->count(3)->create();

        $response = asUser($this->admin)->get(route('tenants.index'));

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Admin/People/IndexTenant')
                ->where('tenants.0.can.update', true)
                ->where('tenants.0.can.delete', true)
                ->has('tenants.0.created_at')
                ->has('tenants.0.updated_at')
                ->has('tenants.0.primary_institution')
                ->has('tenants')
            );
    });

    test('can open the create page', function (): void {
        asUser($this->admin)->get(route('tenants.create'))
            ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/People/CreateTenant'));
    });

    test('the edit page carries the tenant and lets a super admin delete any type', function (TenantType $type): void {
        $institution = Institution::factory()->for($this->tenant)->create(['name' => ['lt' => 'Padalinio institucija', 'en' => 'Unit institution']]);
        $this->tenant->update(['type' => $type, 'primary_institution_id' => $institution->id]);

        asUser($this->admin)->get(route('tenants.edit', $this->tenant))
            ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/People/EditTenant')
            ->where('canDelete', true)
            ->whereType('tenant.id', 'integer')
            ->whereType('tenant.goals_enabled', 'boolean')
            ->whereType('tenant.shortname_vu', ['string', 'null'])
            ->where('tenant.type', $type->value)
            ->where('tenant.primary_institution_id', $institution->id)
            ->where('tenant.primary_institution.name', 'Padalinio institucija')
            ->where('tenant.primary_institution.tenant.id', $this->tenant->id)
            );
    })->with([[TenantType::Padalinys], [TenantType::Pkp]]);

    test('can store tenant', function (): void {
        $tenantData = [
            'fullname' => 'Test Tenant Full Name',
            'shortname' => 'Test',
            'type' => 'pagrindinis',
            'alias' => 'test-tenant',
        ];

        $response = asUser($this->admin)->post(route('tenants.store'), $tenantData);

        $response->assertRedirect(route('tenants.edit', Tenant::query()->firstWhere('alias', 'test-tenant')));

        $this->assertDatabaseHas('tenants', [
            'alias' => 'test-tenant',
            'shortname' => 'Test',
        ]);
    });

    test('creates the main institution from the tenant details when asked', function (TenantType $type, string $slug): void {
        asUser($this->admin)->post(route('tenants.store'), [
            'fullname' => 'VU SA Naujame fakultete', 'shortname' => 'VU SA NF', 'type' => $type->value, 'alias' => 'nf', 'create_institution' => true,
        ])->assertSessionHasNoErrors();

        $tenant = Tenant::query()->firstWhere('alias', 'nf');
        $institution = $tenant->primary_institution;

        expect($institution->tenant_id)->toBe($tenant->id)
            ->and($institution->getTranslation('name', 'lt'))->toBe('VU SA Naujame fakultete')
            ->and($institution->getTranslation('short_name', 'lt'))->toBe('VU SA NF')
            ->and($institution->alias)->toBe('nf')
            ->and($institution->types->pluck('slug')->all())->toBe([$slug]);
    })->with([[TenantType::Padalinys, 'padaliniai'], [TenantType::Pkp, 'pkp']]);

    test('refuses details another institution already uses only when creating one', function (): void {
        Institution::factory()->for($this->tenant)->create(['alias' => 'nf', 'name' => ['lt' => 'VU SA NF', 'en' => 'NF']]);
        $data = ['fullname' => 'VU SA NF', 'shortname' => 'NF', 'type' => 'padalinys', 'alias' => 'nf'];

        asUser($this->admin)->post(route('tenants.store'), [...$data, 'create_institution' => true])
            ->assertSessionHasErrors(['fullname', 'alias']);
        expect(Tenant::query()->where('alias', 'nf')->exists())->toBeFalse();

        asUser($this->admin)->post(route('tenants.store'), $data)->assertSessionHasNoErrors();
        expect(Tenant::query()->firstWhere('alias', 'nf')->primary_institution_id)->toBeNull();
    });

    test('says which characters the technical tag allows', function (): void {
        asUser($this->admin)->post(route('tenants.store'), ['fullname' => 'A', 'shortname' => 'B', 'type' => 'padalinys', 'alias' => 'Naujas ąž'])
            ->assertSessionHasErrors(['alias' => __('forms.validation.tenant_alias_format')]);
    });

    test('can update tenant', function (): void {
        $tenant = Tenant::factory()->create();

        $updateData = [
            'fullname' => 'Updated Tenant Full Name',
            'shortname' => 'Updated',
            'type' => 'pagrindinis',
            'alias' => 'updated-tenant',
        ];

        $response = asUser($this->admin)->from(route('tenants.edit', $tenant))->put(route('tenants.update', $tenant), $updateData);

        $response->assertRedirect(route('tenants.edit', $tenant));

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'alias' => 'updated-tenant',
            'shortname' => 'Updated',
        ]);
    });

    test('can delete an empty tenant of any type', function (TenantType $type): void {
        $tenant = Tenant::factory()->create(['type' => $type]);

        $response = asUser($this->admin)->delete(route('tenants.destroy', $tenant));

        $response->assertRedirect();

        $this->assertDatabaseMissing('tenants', [
            'id' => $tenant->id,
        ]);
    })->with([[TenantType::Padalinys], [TenantType::Pkp]]);

    test('keeps a tenant whose records the database would delete with it, even from the trash', function (): void {
        $tenant = Tenant::factory()->create();
        $problem = Problem::factory()->for($tenant)->create();
        $problem->delete();

        asUser($this->admin)->from(route('tenants.index'))->delete(route('tenants.destroy', $tenant))
            ->assertRedirect(route('tenants.index'))
            ->assertSessionHas('error', __('messages.tenant.has_records'));
        $this->assertModelExists($tenant);
        $this->assertSoftDeleted($problem);
    });

    test('explains why a tenant with its own institution cannot be deleted', function (): void {
        $tenant = Tenant::factory()->create(['type' => TenantType::Pkp]);
        Institution::factory()->for($tenant)->create();

        asUser($this->admin)->from(route('tenants.edit', $tenant))->delete(route('tenants.destroy', $tenant))
            ->assertRedirect(route('tenants.edit', $tenant))
            ->assertSessionHas('error', __('messages.tenant.has_records'));
        $this->assertModelExists($tenant);
    });

    test('homepage editor falls back to Lithuanian for an invalid locale', function (mixed $locale): void {
        $url = route('tenants.editMainPage', ['tenant' => $this->tenant, 'locale' => $locale]);

        asUser($this->admin)->withHeader('Referer', $url)->get($url)
            ->assertOk()
            ->assertSessionHasNoErrors()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Content/EditHomePage')
                ->where('locale', 'lt')
            );
    })->with(['unknown' => 'de', 'array' => [['en']]]);

    test('homepage rejects an unsupported social address', function (): void {
        asUser($this->admin)->post(route('tenants.updateMainPage', $this->tenant), [
            'locale' => 'en',
            'parts' => [[
                'type' => 'social-embed', 'json_content' => ['url' => 'http://www.facebook.com/posts/123'],
            ]],
        ])->assertSessionHasErrors('parts.0.json_content.url');

        expect($this->tenant->homepageContents()->where('locale', 'en')->exists())->toBeFalse();
    });

    test('creates and updates homepage content for the selected locale only', function (): void {
        $otherContent = Content::factory()->create();
        $otherContent->parts()->create([
            'type' => 'tiptap',
            'json_content' => ['type' => 'doc', 'content' => []],
            'order' => 0,
        ]);

        asUser($this->admin)
            ->post(route('tenants.updateMainPage', $this->tenant), [
                'id' => $otherContent->id,
                'locale' => 'en',
                'parts' => [[
                    'type' => 'tiptap',
                    'json_content' => ['type' => 'doc', 'content' => []],
                ]],
            ])
            ->assertRedirect();

        $homepageContent = $this->tenant->homepageContents()->where('locale', 'en')->firstOrFail();

        expect($homepageContent->content_id)->not->toBe($otherContent->id)
            ->and($homepageContent->content->parts)->toHaveCount(1)
            ->and($otherContent->fresh()->parts)->toHaveCount(1);
    });

    test('persists hero-carousel options that have no validation rule of their own', function (): void {
        // ValidatesContentParts' rules are a deliberately permissive union (see its own
        // docblock) — most option keys (autoplay, scrim, grayscale, height, ...) have no
        // rule at all. $request->validated() would silently strip them the moment ANY
        // sibling option key elsewhere in the shared rule set has a rule (Laravel only
        // keeps declared sub-keys once a nested array gets any sub-rule), so the
        // controller must read `parts` from raw input instead — same as
        // PageController::update().
        asUser($this->admin)
            ->post(route('tenants.updateMainPage', $this->tenant), [
                'locale' => 'lt',
                'parts' => [[
                    'type' => 'hero-carousel',
                    'json_content' => [[
                        'title' => 'Slide',
                        'description' => ['type' => 'doc', 'content' => []],
                        'imageSrc' => '',
                        'imageAlt' => '',
                        'align' => 'start',
                        'buttons' => [],
                    ]],
                    'options' => ['autoplay' => true, 'grayscale' => false, 'scrim' => 'strong', 'height' => 'lg'],
                ]],
            ])
            ->assertRedirect();

        $homepageContent = $this->tenant->homepageContents()->where('locale', 'lt')->firstOrFail();
        $part = $homepageContent->content->parts()->first();

        expect($part->options->toArray())->toBe([
            'autoplay' => true,
            'grayscale' => false,
            'scrim' => 'strong',
            'height' => 'lg',
        ]);
    });

    test('rejects a homepage part missing json_content with a validation error instead of a 500', function (): void {
        // EditHomePage.vue submits via `forceFormData: true` — multipart/form-data has no
        // way to represent an empty object, so a fresh, still-empty tiptap block's
        // `json_content: {}` arrives with the key missing entirely, not merely empty.
        // ContentService::updateContentParts() reads it with a bare array access, so
        // without this rule the request 500s instead of failing validation.
        $response = asUser($this->admin)
            ->post(route('tenants.updateMainPage', $this->tenant), [
                'locale' => 'en',
                'parts' => [[
                    'type' => 'tiptap',
                ]],
            ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('parts.0.json_content');

        expect(session('errors')->first('parts.0.json_content'))
            ->toBe(trans('forms.validation.content.part_content_required'));
    });

    test('translates the validation message per admin UI language, not the content locale being edited', function (): void {
        // `lang` (the admin's own interface language, set by the account menu's language switch) and
        // `locale` (which lt/en homepage document is being saved) are independent — this
        // asserts the error text follows the former.
        // Read each response's error bag before the next request overwrites the shared
        // test session's `errors` key.
        $enMessage = asUser($this->admin)->post(route('tenants.updateMainPage', $this->tenant), [
            'lang' => 'en',
            'locale' => 'en',
            'parts' => [['type' => 'tiptap']],
        ])->getSession()->get('errors')->first('parts.0.json_content');

        $ltMessage = asUser($this->admin)->post(route('tenants.updateMainPage', $this->tenant), [
            'lang' => 'lt',
            'locale' => 'en',
            'parts' => [['type' => 'tiptap']],
        ])->getSession()->get('errors')->first('parts.0.json_content');

        expect($enMessage)->toBe('Each content part must have content.')
            ->and($ltMessage)->toBe('Kiekvienas turinio blokas turi turėti turinį.');
    });

    test('clearing all homepage blocks saves an empty list and falls back publicly', function (array $clearedLocales, string $fallback): void {
        $main = Tenant::main() ?? Tenant::factory()->create(['alias' => 'vusa', 'type' => TenantType::Pagrindinis]);
        $mainLtContent = Content::factory()->create();
        $mainLtContent->parts()->create(['type' => 'tiptap', 'json_content' => ['type' => 'doc', 'content' => []], 'order' => 0]);
        $main->homepageContents()->updateOrCreate(['locale' => 'lt'], ['content_id' => $mainLtContent->id]);

        $unit = Tenant::factory()->create(['alias' => 'emptyhome', 'type' => TenantType::Padalinys]);
        $unitLtContent = Content::factory()->create();
        $unitLtContent->parts()->create(['type' => 'tiptap', 'json_content' => ['type' => 'doc', 'content' => []], 'order' => 0]);
        $unit->homepageContents()->create(['content_id' => $unitLtContent->id, 'locale' => 'lt']);

        $unitEnContent = Content::factory()->create();
        $unitEnContent->parts()->create(['type' => 'tiptap', 'json_content' => ['type' => 'doc', 'content' => []], 'order' => 0]);
        $unit->homepageContents()->create(['content_id' => $unitEnContent->id, 'locale' => 'en']);

        foreach ($clearedLocales as $locale) {
            asUser($this->admin)
                ->post(route('tenants.updateMainPage', $unit), ['locale' => $locale, 'parts' => []])
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }

        $fallbackId = ['unit' => $unitLtContent->id, 'main' => $mainLtContent->id][$fallback];
        expect($unitEnContent->fresh()->parts)->toBeEmpty();

        // One visit per case: the test router keeps the controller and its loaded tenant between requests.
        $this->get(route('home', ['subdomain' => $unit->alias, 'lang' => 'en']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('content.id', $fallbackId));
    })->with([
        'English empty: the unit\'s Lithuanian page' => [['en'], 'unit'],
        'both empty: the main unit\'s page' => [['en', 'lt'], 'main'],
    ]);

    test('saving or deleting TenantHomepageContent flushes the whole homepage cache tag after commit', function (): void {
        $content = Content::factory()->create();
        $fallbackKey = 'homepage_content_other_en';
        Cache::tags(['homepage'])->put($fallbackKey, 'cached', 60);

        try {
            DB::transaction(function () use ($content): void {
                $this->tenant->homepageContents()->create(['content_id' => $content->id, 'locale' => 'lt']);
                throw new RuntimeException('Rollback homepage write');
            });
        } catch (RuntimeException) {
            // Expected rollback.
        }

        expect(Cache::tags(['homepage'])->has($fallbackKey))->toBeTrue();

        $homepageContent = $this->tenant->homepageContents()->create(['content_id' => $content->id, 'locale' => 'lt']);
        expect(Cache::tags(['homepage'])->has($fallbackKey))->toBeFalse();

        Cache::tags(['homepage'])->put($fallbackKey, 'cached', 60);
        $homepageContent->delete();
        expect(Cache::tags(['homepage'])->has($fallbackKey))->toBeFalse();
    });

    test('updating a tenant homepage flushes cached fallbacks for other tenants and locales', function (): void {
        $content = Content::factory()->create();
        $this->tenant->homepageContents()->create(['content_id' => $content->id, 'locale' => 'lt']);

        $fallbackKey = 'homepage_content_other_en';
        Cache::tags(['homepage'])->put($fallbackKey, 'cached', 60);

        asUser($this->admin)
            ->post(route('tenants.updateMainPage', $this->tenant), ['locale' => 'lt', 'parts' => []])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        expect(Cache::tags(['homepage'])->has($fallbackKey))->toBeFalse();
    });
});

describe('validation', function (): void {
    beforeEach(function (): void {
        $this->admin = makeAdminUser($this->tenant);
    });

    test('requires fullname for store', function (): void {
        $response = asUser($this->admin)->post(route('tenants.store'), [
            'shortname' => 'Test',
            'type' => 'pagrindinis',
            'alias' => 'test-alias',
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('fullname');
    });

    test('requires shortname for store', function (): void {
        $response = asUser($this->admin)->post(route('tenants.store'), [
            'fullname' => 'Test Tenant',
            'type' => 'pagrindinis',
            'alias' => 'test-alias',
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('shortname');
    });

    test('requires type for store', function (): void {
        $response = asUser($this->admin)->post(route('tenants.store'), [
            'fullname' => 'Test Tenant',
            'shortname' => 'Test',
            'alias' => 'test-alias',
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('type');
    });

    test('requires alias for store', function (): void {
        $response = asUser($this->admin)->post(route('tenants.store'), [
            'fullname' => 'Test Tenant',
            'shortname' => 'Test',
            'type' => 'pagrindinis',
            'alias' => null,
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('alias');
        expect(Tenant::query()->where('fullname', 'Test Tenant')->exists())->toBeFalse();
    });

    test('rejects an alias that is not a valid subdomain', function (string $alias): void {
        $response = asUser($this->admin)->post(route('tenants.store'), [
            'fullname' => 'Test Tenant',
            'shortname' => 'Test',
            'type' => 'pkp',
            'alias' => $alias,
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('alias');
    })->with(['Uppercase', 'with space', 'under_score', '-leading', 'ąžuolas', 'way-too-long-for-a-subdomain']);

    test('cannot clear the alias on update', function (): void {
        $tenant = Tenant::factory()->create();

        $response = asUser($this->admin)->put(route('tenants.update', $tenant), [
            'fullname' => $tenant->fullname,
            'shortname' => $tenant->shortname,
            'type' => 'padalinys',
            'alias' => '',
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('alias');
    });

    test('requires unique alias for store', function (): void {
        Tenant::factory()->create(['alias' => 'existing-alias']);

        $response = asUser($this->admin)->post(route('tenants.store'), [
            'fullname' => 'Test Tenant',
            'shortname' => 'Test',
            'type' => 'pagrindinis',
            'alias' => 'existing-alias',
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('alias');
    });

    test('requires fullname for update', function (): void {
        $tenant = Tenant::factory()->create();

        $response = asUser($this->admin)->put(route('tenants.update', $tenant), [
            'shortname' => 'Updated',
            'type' => 'pagrindinis',
            'alias' => 'updated-alias',
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('fullname');
    });
});

describe('relationships', function (): void {
    beforeEach(function (): void {
        $this->admin = makeAdminUser($this->tenant);
    });

    test('tenant has proper model structure', function (): void {
        $tenant = Tenant::factory()->create([
            'fullname' => 'Test Full Name',
            'shortname' => 'TFN',
            'alias' => 'test-alias',
            'type' => TenantType::Pagrindinis,
        ]);

        expect($tenant->fullname)->toBe('Test Full Name')
            ->and($tenant->shortname)->toBe('TFN')
            ->and($tenant->alias)->toBe('test-alias')
            // `type` is cast to TenantType, so this asserts the enum rather than the raw column.
            ->and($tenant->type)->toBe(TenantType::Pagrindinis)
            ->and($tenant->isMain())->toBeTrue();
    });

    test('tenant types are properly validated', function (): void {
        $tenant = Tenant::factory()->create(['type' => TenantType::Padalinys]);

        expect($tenant->type)->toBe(TenantType::Padalinys)
            ->and(TenantType::representational())->toContain($tenant->type)
            ->and($tenant->isMain())->toBeFalse();
    });

    test('a string column value still casts to the enum', function (): void {
        // Rows written before the cast existed (and any raw insert) hold plain strings.
        $tenant = Tenant::factory()->create(['type' => 'pkp']);

        expect($tenant->fresh()->type)->toBe(TenantType::Pkp);
    });

    test('representational scope excludes pkp tenants', function (): void {
        $pkp = Tenant::factory()->create(['type' => TenantType::Pkp]);
        $padalinys = Tenant::factory()->create(['type' => TenantType::Padalinys]);

        $ids = Tenant::query()->representational()->pluck('id');

        expect($ids)->toContain($padalinys->id)
            ->not->toContain($pkp->id);
    });
});

describe('primary institution', function (): void {
    test('the tenant collection provides the selected institution without loading all candidates', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create([
            'name' => ['lt' => 'Padalinio institucija', 'en' => 'Tenant institution'],
            'archived_at' => now(),
        ]);
        $this->tenant->update(['primary_institution_id' => $institution->id]);

        asUser(makeAdminUser($this->tenant))->get(route('tenants.index'))
            ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('assignableInstitutions')
            ->where('tenants', function ($tenants) use ($institution): bool {
                $tenant = collect($tenants)->firstWhere('id', $this->tenant->id);
                expect($tenant['can_view_primary_institution'])->toBeTrue()
                    ->and($tenant['primary_institution'])->toMatchArray([
                        'id' => $institution->id,
                        'name' => 'Padalinio institucija',
                        'is_active' => false,
                        'tenant' => ['id' => $this->tenant->id, 'shortname' => $this->tenant->shortname],
                    ]);

                return true;
            })
            );
    });

    test('a tenant can select its own institution or clear the selection', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create();
        $payload = [...$this->tenant->only(['fullname', 'shortname', 'alias', 'shortname_vu']), 'type' => $this->tenant->type->value];
        $admin = makeAdminUser($this->tenant);

        asUser($admin)->patch(route('tenants.update', $this->tenant), [
            ...$payload, 'primary_institution_id' => $institution->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        expect($this->tenant->fresh()->primary_institution_id)->toBe($institution->id);

        asUser($admin)->patch(route('tenants.update', $this->tenant), [
            ...$payload, 'primary_institution_id' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();
        expect($this->tenant->fresh()->primary_institution_id)->toBeNull();
    });

    test('a tenant rejects an institution outside its live candidate set', function (string $candidate): void {
        $institution = match ($candidate) {
            'other tenant' => Institution::factory()->for(Tenant::factory())->create(),
            'deleted' => Institution::factory()->for($this->tenant)->create(),
            default => null,
        };
        if ($candidate === 'deleted') {
            $institution->delete();
        }
        $id = $institution?->id ?? (string) Str::ulid();

        asUser(makeAdminUser($this->tenant))->patch(route('tenants.update', $this->tenant), [
            ...$this->tenant->only(['fullname', 'shortname', 'alias', 'shortname_vu']),
            'type' => $this->tenant->type->value,
            'primary_institution_id' => $id,
        ])->assertSessionHasErrors('primary_institution_id');
        expect($this->tenant->fresh()->primary_institution_id)->toBeNull();
    })->with(['other tenant', 'deleted', 'missing']);

    test('a new tenant cannot select an institution belonging to an existing tenant', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create();

        asUser(makeAdminUser($this->tenant))->post(route('tenants.store'), [
            'fullname' => 'New tenant with invalid institution',
            'shortname' => 'New invalid',
            'type' => TenantType::Padalinys->value,
            'primary_institution_id' => $institution->id,
        ])->assertSessionHasErrors('primary_institution_id');
        $this->assertDatabaseMissing('tenants', ['fullname' => 'New tenant with invalid institution']);
    });
});
