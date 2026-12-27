<?php

use App\Models\QuickLink;
use App\Models\Role;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();

    $role = Role::firstOrCreate(['name' => ResponsibilitySeeder::UNIT_COMMUNICATION, 'guard_name' => 'web']);
    $role->givePermissionTo([
        'quickLinks.read.padalinys',
        'quickLinks.create.padalinys',
        'quickLinks.update.padalinys',
        'quickLinks.delete.padalinys',
    ]);

    $this->user = makeUser($this->tenant);
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

    $this->quickLink = QuickLink::factory()->for($this->tenant)->create([
        'text' => 'Test Quick Link',
        'link' => 'https://example.com',
        'lang' => 'lt',
        'order' => 1,
    ]);
});

describe('unauthorized access', function (): void {
    test('cannot access index', function (): void {
        asUser($this->user)
            ->get(route('quickLinks.index'))
            ->assertStatus(403);
    });

    test('cannot access create page', function (): void {
        asUser($this->user)
            ->get(route('quickLinks.create'))
            ->assertStatus(403);
    });

    test('cannot store quick link', function (): void {
        asUser($this->user)
            ->post(route('quickLinks.store'), [
                'text' => 'New Link',
                'link' => 'https://new.example.com',
            ])
            ->assertStatus(403);
    });

    test('cannot access edit page', function (): void {
        asUser($this->user)
            ->get(route('quickLinks.edit', $this->quickLink))
            ->assertStatus(403);
    });

    test('cannot update quick link', function (): void {
        asUser($this->user)
            ->patch(route('quickLinks.update', $this->quickLink), [
                'text' => 'Updated',
                'link' => 'https://updated.example.com',
            ])
            ->assertStatus(403);
    });

    test('cannot change quick link status', function (): void {
        asUser($this->user)
            ->patch(route('quickLinks.updateStatus', $this->quickLink), ['is_active' => false])
            ->assertStatus(403);
    });

    test('cannot delete quick link', function (): void {
        asUser($this->user)
            ->delete(route('quickLinks.destroy', $this->quickLink))
            ->assertStatus(403);
    });
});

describe('authorized access', function (): void {
    test('can access index', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('quickLinks.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Content/IndexQuickLink')
                ->has('quickLinks')
                ->has('tenants')
                ->has('currentLang')
            );
    });

    test('can access create page', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('quickLinks.create'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Content/CreateQuickLink')
                ->has('tenantOptions')
            );
    });

    test('create page prefills the tenant and language the index was scoped to', function (): void {
        asUser($this->admin)
            ->get(route('quickLinks.create', ['tenant' => $this->tenant->id, 'lang' => 'en']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('defaultTenantId', $this->tenant->id)
                ->where('defaultLang', 'en')
            );
    });

    test('can store quick link with valid data', function (): void {
        $response = asUser($this->admin)
            ->post(route('quickLinks.store'), [
                'text' => 'New Quick Link',
                'link' => 'https://new.example.com',
                'lang' => 'en',
                'icon' => 'home',
                'is_important' => true,
                'tenant_id' => $this->tenant->id,
            ])
            ->assertStatus(302)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('quick_links', [
            'text' => 'New Quick Link',
            'link' => 'https://new.example.com',
            'lang' => 'en',
            'tenant_id' => $this->tenant->id,
        ]);

        $created = QuickLink::where('text', 'New Quick Link')->sole();
        $response->assertRedirectToRoute('quickLinks.edit', $created)->assertSessionHas('success');
        asUser($this->admin)->get(route('quickLinks.edit', $created))->assertOk();
    });

    test('cannot store quick link without required fields', function (): void {
        asUser($this->admin)
            ->post(route('quickLinks.store'), [
                'text' => '',
                'link' => '',
            ])
            ->assertStatus(302)
            ->assertSessionHasErrors(['text', 'link', 'tenant_id']);
    });

    test('can access edit page', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('quickLinks.edit', $this->quickLink))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Content/EditQuickLink')
                ->has('quickLink')
                ->where('quickLink.id', $this->quickLink->id)
                ->has('tenantOptions')
            );
    });

    test('can update quick link', function (): void {
        asUser($this->admin)
            ->patch(route('quickLinks.update', $this->quickLink), [
                'text' => 'Updated Link',
                'link' => 'https://updated.example.com',
                'lang' => 'en',
                'icon' => 'star',
                'is_active' => false,
                'is_important' => false,
                'tenant_id' => $this->tenant->id,
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('quick_links', [
            'id' => $this->quickLink->id,
            'text' => 'Updated Link',
            'link' => 'https://updated.example.com',
            'lang' => 'en',
            'is_active' => false,
        ]);
    });

    test('a link turned off leaves the public site until it is turned on again', function (): void {
        $publicLinks = fn (): array => collect($this->get(route('home', ['subdomain' => 'www', 'lang' => 'lt']))
            ->assertOk()->viewData('page')['props']['tenant']['links'])->pluck('id')->all();

        $this->quickLink->update(['tenant_id' => Tenant::main()->id]);
        $this->admin->givePermissionTo('quickLinks.update.*');
        expect($publicLinks())->toContain($this->quickLink->id);

        asUser($this->admin)->patch(route('quickLinks.updateStatus', $this->quickLink), ['is_active' => false])->assertSessionHas('success');
        expect($this->quickLink->fresh()->is_active)->toBeFalse()
            ->and($publicLinks())->not->toContain($this->quickLink->id);

        asUser($this->admin)->patch(route('quickLinks.updateStatus', $this->quickLink), ['is_active' => true]);
        expect($publicLinks())->toContain($this->quickLink->id);
    });

    test('can delete quick link', function (): void {
        asUser($this->admin)
            ->delete(route('quickLinks.destroy', $this->quickLink))
            ->assertStatus(302)
            ->assertRedirect(route('quickLinks.index'))
            ->assertSessionHas('info');

        $this->assertSoftDeleted('quick_links', [
            'id' => $this->quickLink->id,
        ]);
    });

    test('show deleted index returns only trashed quick links', function (): void {
        $trashedQuickLink = QuickLink::factory()->for($this->tenant)->create([
            'text' => 'Deleted Quick Link',
            'lang' => 'lt',
            'order' => 2,
        ]);
        $trashedQuickLink->delete();

        $response = asUser($this->admin)
            ->get(route('quickLinks.index', [
                'tenant' => $this->tenant->id,
                'lang' => 'lt',
                'showDeleted' => 'true',
            ]));

        $response->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Content/IndexQuickLink')
                ->where('showDeleted', true)
                ->where('deletedCount', 1)
                ->has('quickLinks')
            );

        $ids = collect($response->viewData('page')['props']['quickLinks'])->pluck('id');

        expect($ids)->toContain($trashedQuickLink->id)
            ->and($ids)->not->toContain($this->quickLink->id);
    });

    test('deleted count includes both languages in readable tenants', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->first();

        $deletedQuickLink = QuickLink::factory()->for($this->tenant)->create(['lang' => 'lt']);
        $deletedQuickLink->delete();

        $deletedEnglishQuickLink = QuickLink::factory()->for($this->tenant)->create(['lang' => 'en']);
        $deletedEnglishQuickLink->delete();

        $deletedOtherTenantQuickLink = QuickLink::factory()->for($otherTenant)->create(['lang' => 'lt']);
        $deletedOtherTenantQuickLink->delete();

        asUserWithInertia($this->admin)
            ->get(route('quickLinks.index', [
                'tenant' => $this->tenant->id,
                'lang' => 'lt',
            ]))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->where('deletedCount', 2));
    });
});

describe('update order', function (): void {
    beforeEach(function (): void {
        $this->quickLink2 = QuickLink::factory()->for($this->tenant)->create([
            'lang' => 'lt',
            'order' => 2,
        ]);
        $this->quickLink3 = QuickLink::factory()->for($this->tenant)->create([
            'lang' => 'lt',
            'order' => 3,
        ]);
    });

    test('can update order of multiple quick links', function (): void {
        asUser($this->admin)
            ->post(route('quickLinks.update-order'), [
                'orderList' => [
                    ['id' => $this->quickLink->id, 'order' => 3],
                    ['id' => $this->quickLink2->id, 'order' => 1],
                    ['id' => $this->quickLink3->id, 'order' => 2],
                ],
                'tenant_id' => $this->tenant->id,
                'lang' => 'lt',
            ])
            ->assertStatus(302)
            ->assertRedirect(route('quickLinks.index', ['tenant' => $this->tenant->id, 'lang' => 'lt']))
            ->assertSessionHas('success');

        expect(QuickLink::find($this->quickLink->id)->order)->toBe(3)
            ->and(QuickLink::find($this->quickLink2->id)->order)->toBe(1)
            ->and(QuickLink::find($this->quickLink3->id)->order)->toBe(2);
    });

    test('unauthorized user cannot update order', function (): void {
        asUser($this->user)
            ->post(route('quickLinks.update-order'), [
                'orderList' => [
                    ['id' => $this->quickLink->id, 'order' => 99],
                ],
            ])
            ->assertStatus(403);

        expect(QuickLink::find($this->quickLink->id)->order)->toBe(1);
    });
});

describe('tenant isolation', function (): void {
    beforeEach(function (): void {
        $this->otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->first();
        $this->otherQuickLink = QuickLink::factory()->for($this->otherTenant)->create([
            'lang' => 'lt',
        ]);
    });

    test('index filters quick links by tenant', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('quickLinks.index', ['tenant' => $this->tenant->id, 'lang' => 'lt']))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Content/IndexQuickLink')
                ->has('quickLinks')
                ->where('quickLinks', fn ($links) => collect($links)->every(fn ($link) => $link['tenant_id'] === $this->tenant->id))
            );
    });

    test('index includes both languages but never another tenant even with a crafted scope', function (): void {
        $english = QuickLink::factory()->for($this->tenant)->create(['lang' => 'en']);

        asUserWithInertia($this->admin)
            ->get(route('quickLinks.index', ['tenant' => $this->otherTenant->id, 'lang' => 'en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('quickLinks', fn ($links) => collect($links)->pluck('id')->sort()->values()->all()
                    === collect([$this->quickLink->id, $english->id])->sort()->values()->all())
                ->where('tenant.id', $this->tenant->id)
            );
    });

    test('global readers see all representational tenants in one collection', function (): void {
        $this->admin->givePermissionTo('quickLinks.read.*');
        $english = QuickLink::factory()->for($this->otherTenant)->create(['lang' => 'en']);

        asUserWithInertia($this->admin)
            ->get(route('quickLinks.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('quickLinks', fn ($links) => collect($links)->pluck('id')->contains($this->quickLink->id)
                    && collect($links)->pluck('id')->contains($english->id))
                ->where('reorderTenants', fn ($tenants) => collect($tenants)->pluck('id')->all() === [$this->tenant->id])
            );
    });

    test('cannot edit other tenant quick link', function (): void {
        asUser($this->admin)
            ->get(route('quickLinks.edit', $this->otherQuickLink))
            ->assertStatus(403);
    });

    test('cannot change the status of another tenant quick link', function (): void {
        asUser($this->admin)
            ->patch(route('quickLinks.updateStatus', $this->otherQuickLink), ['is_active' => false])
            ->assertStatus(403);

        expect($this->otherQuickLink->fresh()->is_active)->toBeTrue();
    });

    test('cannot update other tenant quick link', function (): void {
        asUser($this->admin)
            ->patch(route('quickLinks.update', $this->otherQuickLink), [
                'text' => 'Hacked',
                'link' => 'https://evil.com',
            ])
            ->assertStatus(403);
    });

    test('create page does not prefill a tenant outside the user\'s scope', function (): void {
        asUser($this->admin)
            ->get(route('quickLinks.create', ['tenant' => $this->otherTenant->id]))
            ->assertInertia(fn (Assert $page) => $page->where('defaultTenantId', null));
    });

    test('cannot store quick link into another tenant', function (): void {
        asUser($this->admin)
            ->post(route('quickLinks.store'), [
                'text' => 'Foreign',
                'link' => 'https://example.com',
                'lang' => 'lt',
                'tenant_id' => $this->otherTenant->id,
            ])
            ->assertSessionHasErrors('tenant_id');

        $this->assertDatabaseMissing('quick_links', ['text' => 'Foreign']);
    });

    test('cannot move own quick link into another tenant', function (): void {
        asUser($this->admin)
            ->patch(route('quickLinks.update', $this->quickLink), [
                'text' => 'Moved',
                'link' => 'https://example.com',
                'lang' => 'lt',
                'tenant_id' => $this->otherTenant->id,
            ])
            ->assertSessionHasErrors('tenant_id');

        expect($this->quickLink->fresh()->tenant_id)->toBe($this->tenant->id);
    });

    test('reordering a batch that includes another tenant quick link changes nothing', function (): void {
        $otherOrder = $this->otherQuickLink->order;

        asUser($this->admin)
            ->post(route('quickLinks.update-order'), [
                'orderList' => [
                    ['id' => $this->quickLink->id, 'order' => 5],
                    ['id' => $this->otherQuickLink->id, 'order' => 6],
                ],
            ])
            ->assertStatus(403);

        expect($this->quickLink->fresh()->order)->toBe(1)
            ->and($this->otherQuickLink->fresh()->order)->toBe($otherOrder);
    });
});
