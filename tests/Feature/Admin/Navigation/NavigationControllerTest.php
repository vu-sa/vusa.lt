<?php

use App\Models\Navigation;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::FULL_ADMIN, $this->tenant);

    $this->navigation = Navigation::factory()->create([
        'name' => 'Test Navigation',
        'url' => '/test-nav',
        'parent_id' => 0,
        'order' => 1,
        'lang' => 'lt',
    ]);
});

describe('cache functionality', function (): void {
    test('navigation cache is cleared when navigation is saved', function (): void {
        $cache = Cache::store();
        $key = 'navigation:public:lt';
        $cache->put($key, 'cached payload', 60);
        expect($cache->has($key))->toBeTrue();

        $updateData = getControllerTestData('Navigation')['valid'];
        $updateData['name'] = 'Updated for cache test';

        asUser($this->admin)
            ->patch(route('navigation.update', $this->navigation), $updateData)
            ->assertStatus(302);

        expect($cache->has($key))->toBeFalse();
        $this->assertDatabaseHas('navigation', [
            'id' => $this->navigation->id,
            'name' => 'Updated for cache test',
        ]);
    });

    test('navigation cache is cleared when navigation is created', function (): void {
        $cache = Cache::store();
        $key = 'navigation:public:lt';
        $cache->put($key, 'cached payload', 60);
        expect($cache->has($key))->toBeTrue();

        $validData = getControllerTestData('Navigation')['valid'];
        $validData['name'] = 'Cache test navigation';

        asUser($this->admin)
            ->post(route('navigation.store'), $validData)
            ->assertStatus(302);

        expect($cache->has($key))->toBeFalse();
        $this->assertDatabaseHas('navigation', [
            'name' => 'Cache test navigation',
        ]);
    });
});

describe('unauthorized access', function (): void {
    test('cannot access index page', function (): void {
        asUser($this->user)
            ->get(route('navigation.index'))
            ->assertStatus(403);
    });

    test('cannot access create page', function (): void {
        asUser($this->user)
            ->get(route('navigation.create'))
            ->assertStatus(403);
    });

    test('cannot store navigation', function (): void {
        $validData = getControllerTestData('Navigation')['valid'];

        asUser($this->user)
            ->post(route('navigation.store'), $validData)
            ->assertStatus(403);
    });

    test('cannot access edit page', function (): void {
        asUser($this->user)
            ->get(route('navigation.edit', $this->navigation))
            ->assertStatus(403);
    });

    test('cannot update navigation', function (): void {
        $updateData = getControllerTestData('Navigation')['valid'];

        asUser($this->user)
            ->patch(route('navigation.update', $this->navigation), $updateData)
            ->assertStatus(403);
    });

    test('cannot delete navigation', function (): void {
        asUser($this->user)
            ->delete(route('navigation.destroy', $this->navigation))
            ->assertStatus(403);
    });

    test('cannot update navigation order', function (): void {
        asUser($this->user)
            ->post(route('navigation.updateOrder'), [
                'navigation' => [
                    ['id' => $this->navigation->id],
                ],
            ])
            ->assertStatus(403);
    });
});

describe('tenant isolation', function (): void {
    // Navigation is a globally-scoped model (see NavigationPolicy / HasCommonChecks —
    // it has no `tenant`/`tenants` relation), so it is only ever granted via the
    // blanket `navigation.*.all` permission. There is no per-tenant "own padalinys"
    // scope to isolate — a role limited to a tenant-scoped permission is simply
    // denied outright, which is what this asserts.
    test('a tenant-scoped role without the .all permission cannot manage navigation', function (): void {
        $tenantScopedUser = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

        asUser($tenantScopedUser)
            ->get(route('navigation.index'))
            ->assertStatus(403);
    });
});

describe('authorized access', function (): void {
    test('can access index page', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('navigation.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Navigation/IndexNavigation')
                ->has('navigation')
                ->where('lang', 'lt')
                ->has('translationSummary')
            );
    });

    test('index serializes is_active as a real boolean, not 0/1', function (): void {
        // reka-ui's Switch computes `checked` via `modelValue === true` (strict
        // equality — see node_modules/reka-ui/dist/Switch/SwitchRoot.js). Without a
        // `boolean` cast on the model, `toArray()`/JSON serialize `is_active` as an
        // int, and every switch in the builder renders as off regardless of the
        // actual value.
        $response = asUser($this->admin)->get(route('navigation.index'));

        $navigation = $response->viewData('page')['props']['navigation'];
        expect($navigation[0]['is_active'])->toBeBool();
    });

    test('index defaults the builder language to the current app locale', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('navigation.index'))
            ->assertInertia(fn (Assert $page) => $page->where('lang', app()->getLocale()));
    });

    test('?lang=en scopes the tree and deleted count to English regardless of app locale', function (): void {
        Navigation::factory()->create(['lang' => 'en', 'name' => 'English Root', 'parent_id' => 0]);
        $trashedEnglish = Navigation::factory()->create(['lang' => 'en']);
        $trashedEnglish->delete();

        $response = asUserWithInertia($this->admin)
            ->get(route('navigation.index', ['lang' => 'en']))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('lang', 'en')
                ->where('deletedCount', 1)
            );

        $names = collect($response->viewData('page')['props']['navigation'])->pluck('name');
        expect($names)->toContain('English Root')
            ->and($names)->not->toContain('Test Navigation');
    });

    test('an invalid lang value falls back to the app locale', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('navigation.index', ['lang' => 'fr']))
            ->assertInertia(fn (Assert $page) => $page->where('lang', app()->getLocale()));
    });

    test('header root creation opens the index sheet in the selected language', function (): void {
        asUser($this->admin)
            ->get(route('navigation.create', ['parent_id' => 0, 'location' => 'header', 'lang' => 'en']))
            ->assertRedirectToRoute('navigation.index', ['create' => 1, 'lang' => 'en']);
    });

    test('footer root creation opens the full page', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('navigation.create', ['location' => 'footer', 'lang' => 'en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Navigation/CreateNavigation')
                ->where('parent_id', 0)
                ->where('location', 'footer')
                ->where('lang', 'en')
                ->has('parentElements')
                ->has('topicOptions')
            );
    });

    test('can access create page with parent_id', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('navigation.create', ['parent_id' => $this->navigation->id]))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Navigation/CreateNavigation')
                ->has('parent_id')
                ->has('parentElements')
                ->where('parent_id', $this->navigation->id)
            );
    });

    test('can store navigation with valid data', function (): void {
        $validData = getControllerTestData('Navigation')['valid'];
        $uniqueSuffix = time();
        $validData['name'] = 'New Navigation '.$uniqueSuffix;
        $validData['url'] = '/new-nav-'.$uniqueSuffix;

        $response = asUser($this->admin)
            ->post(route('navigation.store'), $validData)
            ->assertStatus(302)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('navigation', [
            'name' => $validData['name'],
            'url' => $validData['url'],
            'parent_id' => $validData['parent_id'],
            'lang' => $validData['lang'],
        ]);

        $response->assertRedirectToRoute('navigation.index', ['lang' => $validData['lang']]);
    });

    test('navigation is created with correct order', function (): void {
        // Create another navigation with the same parent
        Navigation::factory()->create([
            'parent_id' => 0,
            'order' => 5,
        ]);

        $validData = getControllerTestData('Navigation')['valid'];
        $validData['name'] = 'Navigation with order';
        $validData['parent_id'] = 0;

        asUser($this->admin)
            ->post(route('navigation.store'), $validData)
            ->assertStatus(302);

        $navigation = Navigation::where('name', 'Navigation with order')->first();
        expect($navigation->order)->toBe(6); // Should be max(5) + 1
    });

    test('child navigation inherits parent language', function (): void {
        $parentNav = Navigation::factory()->create([
            'lang' => 'en',
            'parent_id' => 0,
        ]);

        $validData = getControllerTestData('Navigation')['valid'];
        $validData['parent_id'] = $parentNav->id;
        $validData['name'] = 'Child navigation';

        asUser($this->admin)
            ->post(route('navigation.store'), $validData)
            ->assertStatus(302);

        $this->assertDatabaseHas('navigation', [
            'name' => 'Child navigation',
            'parent_id' => $parentNav->id,
            'lang' => 'en', // Should inherit from parent
        ]);
    });

    test('a root can pick an explicit language independent of the request locale', function (): void {
        asUser($this->admin)
            ->post(route('navigation.store'), [
                'name' => 'English root',
                'url' => '/english-root',
                'parent_id' => 0,
                'lang' => 'en',
                'is_active' => true,
                'extra_attributes' => [],
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('navigation', [
            'name' => 'English root',
            'parent_id' => 0,
            'lang' => 'en',
        ]);
    });

    test('header root editing opens the index sheet and supplies the linked root', function (): void {
        $this->navigation->update(['lang' => 'en']);
        $redirect = ['edit' => $this->navigation->id, 'lang' => 'en'];

        asUser($this->admin)
            ->get(route('navigation.edit', $this->navigation))
            ->assertRedirectToRoute('navigation.index', $redirect);

        asUserWithInertia($this->admin)
            ->get(route('navigation.index', $redirect))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('linkedRoot', [
                'id' => $this->navigation->id,
                'name' => $this->navigation->name,
                'url' => $this->navigation->url,
                'parent_id' => 0,
                'lang' => 'en',
                'order' => $this->navigation->order,
                'is_active' => $this->navigation->is_active,
                'extra_attributes' => $this->navigation->extra_attributes,
                'created_at' => $this->navigation->created_at->toJSON(),
                'updated_at' => $this->navigation->updated_at->toJSON(),
            ]));
    });

    test('index ignores edit links to children, footer roots and trashed roots', function (): void {
        $child = Navigation::factory()->create(['parent_id' => $this->navigation->id]);
        $footer = Navigation::factory()->create(['parent_id' => 0, 'extra_attributes' => ['location' => 'footer']]);
        $trashed = Navigation::factory()->create(['parent_id' => 0]);
        $trashed->delete();

        foreach ([$child->id, $footer->id, $trashed->id, 'invalid'] as $id) {
            asUserWithInertia($this->admin)
                ->get(route('navigation.index', ['edit' => $id]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->where('linkedRoot', null));
        }
    });

    test('index hides the linked root from a navigation reader without update permission', function (): void {
        $this->user->givePermissionTo('navigations.read.*');

        asUserWithInertia($this->user)
            ->get(route('navigation.index', ['edit' => $this->navigation->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('linkedRoot', null));
    });

    test('create and edit share live menu items in the same language and location', function (): void {
        $root = Navigation::factory()->create([
            'parent_id' => 0, 'lang' => 'en', 'order' => 2, 'extra_attributes' => ['location' => 'footer'],
        ]);
        $child = Navigation::factory()->create([
            'parent_id' => $root->id, 'lang' => 'en', 'order' => 1, 'is_active' => false, 'extra_attributes' => ['location' => 'footer'],
        ]);
        Navigation::factory()->create(['parent_id' => 0, 'lang' => 'lt', 'extra_attributes' => ['location' => 'footer']]);
        Navigation::factory()->create(['parent_id' => 0, 'lang' => 'en', 'extra_attributes' => ['location' => 'header']]);
        Navigation::factory()->create(['parent_id' => $root->id, 'lang' => 'en', 'extra_attributes' => ['location' => 'footer']])->delete();

        foreach ([route('navigation.create', ['parent_id' => $root->id]), route('navigation.edit', $root)] as $url) {
            asUserWithInertia($this->admin)->get($url)->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->has('menuItems', 2)
                    ->has('menuItems.0', fn (Assert $item) => $item
                        ->where('id', $child->id)
                        ->where('name', $child->name)
                        ->where('url', $child->url)
                        ->where('parent_id', $root->id)
                        ->where('lang', 'en')
                        ->where('order', 1)
                        ->where('is_active', false)
                        ->where('extra_attributes', ['location' => 'footer'])
                    )
                    ->where('menuItems.1.id', $root->id)
                );
        }
    });

    test('can update navigation with valid data', function (): void {
        $updateData = getControllerTestData('Navigation')['valid'];
        $updateData['name'] = 'Updated Navigation';
        $updateData['url'] = '/updated-nav';

        asUser($this->admin)
            ->patch(route('navigation.update', $this->navigation), $updateData)
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('navigation', [
            'id' => $this->navigation->id,
            'name' => 'Updated Navigation',
            'url' => '/updated-nav',
        ]);
    });

    test('can toggle is_active on a root navigation item', function (): void {
        // Roots are ordinary `navigation` rows with `parent_id = 0` and `url = '#'` —
        // the builder's new root-level Switch (NavigationRootItem.vue) patches through
        // the same `navigation.update` route as any child link.
        $root = Navigation::factory()->create([
            'name' => 'Root Item',
            'url' => '#',
            'parent_id' => 0,
            'lang' => 'lt',
            'is_active' => true,
        ]);

        asUser($this->admin)
            ->patch(route('navigation.update', $root), [
                'name' => $root->name,
                'url' => $root->url,
                'parent_id' => 0,
                'lang' => 'lt',
                'is_active' => false,
                'extra_attributes' => [],
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('navigation', [
            'id' => $root->id,
            'is_active' => false,
        ]);
    });

    test('can update navigation extra_attributes presentation fields', function (): void {
        $updateData = getControllerTestData('Navigation')['valid'];
        $updateData['extra_attributes'] = [
            'type' => 'card',
            'image' => 'https://example.com/hero.jpg',
            'image_overlay' => 'heavy',
            'image_blur' => 4,
            'image_focal' => '30% 70%',
            'image_gradient' => 'full',
            'new_tab' => true,
            'badge_variant' => 'emerald',
            'col_span' => 2,
        ];

        asUser($this->admin)
            ->patch(route('navigation.update', $this->navigation), $updateData)
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->navigation->refresh();
        expect($this->navigation->extra_attributes)
            ->toMatchArray([
                'type' => 'card',
                'image_overlay' => 'heavy',
                'image_blur' => 4,
                'image_focal' => '30% 70%',
                'new_tab' => true,
                'badge_variant' => 'emerald',
                'col_span' => 2,
            ]);
    });

    test('rejects an invalid image_focal format', function (): void {
        $updateData = getControllerTestData('Navigation')['valid'];
        $updateData['extra_attributes'] = ['type' => 'card', 'image' => '/a.jpg', 'image_focal' => 'centered'];

        asUser($this->admin)
            ->patch(route('navigation.update', $this->navigation), $updateData)
            ->assertSessionHasErrors(['extra_attributes.image_focal']);
    });

    test('rejects an invalid badge_variant', function (): void {
        $updateData = getControllerTestData('Navigation')['valid'];
        $updateData['extra_attributes'] = ['badge_variant' => 'purple'];

        asUser($this->admin)
            ->patch(route('navigation.update', $this->navigation), $updateData)
            ->assertSessionHasErrors(['extra_attributes.badge_variant']);
    });

    test('a heading requires a name', function (): void {
        asUser($this->admin)
            ->post(route('navigation.store'), [
                'name' => null,
                'url' => '#',
                'parent_id' => 0,
                'is_active' => true,
                'extra_attributes' => ['type' => 'heading'],
            ])
            ->assertSessionHasErrors(['name']);
    });

    test('a card requires an image', function (): void {
        $data = getControllerTestData('Navigation')['valid'];
        $data['extra_attributes'] = ['type' => 'card'];

        asUser($this->admin)
            ->post(route('navigation.store'), $data)
            ->assertSessionHasErrors(['extra_attributes.image' => trans('navigation.validation.image_required')]);

        // An older item without one can still be hidden.
        asUser($this->admin)
            ->patch(route('navigation.update', $this->navigation), ['is_active' => false] + $data)
            ->assertSessionHasNoErrors();
    });

    test('drops what the chosen type cannot show', function (string $type, array $kept): void {
        $data = getControllerTestData('Navigation')['valid'];
        $data['extra_attributes'] = [
            'type' => $type, 'column' => 2, 'description' => 'Aprašymas', 'icon' => 'book-20-regular',
            'featured' => true, 'small_text' => 'Nauja', 'image' => '/a.jpg', 'cta' => 'Registruokis',
        ];

        asUser($this->admin)
            ->patch(route('navigation.update', $this->navigation), $data)
            ->assertSessionHasNoErrors();

        expect(array_keys($this->navigation->refresh()->extra_attributes))
            ->toEqualCanonicalizing(['type', 'location', 'column', ...$kept]);
    })->with([
        'link' => ['link', ['description', 'icon', 'featured', 'small_text']],
        'card' => ['card', ['description', 'small_text', 'image', 'cta']],
        'heading' => ['heading', ['icon']],
        'divider' => ['divider', []],
    ]);

    test('saves each badge colour', function (string $colour): void {
        $data = getControllerTestData('Navigation')['valid'];
        $data['extra_attributes'] = ['badge_variant' => $colour];

        asUser($this->admin)
            ->patch(route('navigation.update', $this->navigation), $data)
            ->assertSessionHasNoErrors();

        expect($this->navigation->refresh()->extra_attributes['badge_variant'])->toBe($colour);
    })->with(['rose', 'emerald', 'amber', 'sky', 'zinc']);

    test('can delete navigation', function (): void {
        asUser($this->admin)
            ->delete(route('navigation.destroy', $this->navigation))
            ->assertStatus(302)
            ->assertRedirect(route('navigation.index'))
            ->assertSessionHas('info');

        $this->assertSoftDeleted('navigation', [
            'id' => $this->navigation->id,
        ]);
    });

    test('show deleted index returns only trashed navigation records', function (): void {
        $trashedChild = Navigation::factory()->create([
            'name' => 'Deleted Child Navigation',
            'url' => '/deleted-child',
            'parent_id' => $this->navigation->id,
            'order' => 2,
            'lang' => 'lt',
        ]);
        $trashedChild->delete();

        $response = asUser($this->admin)
            ->get(route('navigation.index', ['showDeleted' => 'true']));

        $response->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Navigation/IndexNavigation')
                ->where('showDeleted', true)
                ->where('deletedCount', 1)
                ->has('navigation')
            );

        $ids = collect($response->viewData('page')['props']['navigation'])->pluck('id');

        expect($ids)->toContain($trashedChild->id)
            ->and($ids)->not->toContain($this->navigation->id);
    });

    test('deleted count only includes records for the current language', function (): void {
        $deletedLithuanianNavigation = Navigation::factory()->create(['lang' => 'lt']);
        $deletedLithuanianNavigation->delete();

        $deletedEnglishNavigation = Navigation::factory()->create(['lang' => 'en']);
        $deletedEnglishNavigation->delete();

        asUserWithInertia($this->admin)
            ->get(route('navigation.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->where('deletedCount', 1));
    });

    test('can store divider navigation without name', function (): void {
        asUser($this->admin)
            ->post(route('navigation.store'), [
                'name' => null,
                'url' => '#',
                'parent_id' => 0,
                'is_active' => true,
                'extra_attributes' => ['type' => 'divider'],
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('navigation', [
            'url' => '#',
            'parent_id' => 0,
        ]);
    });

    test('null parent_id is coerced to zero', function (): void {
        asUser($this->admin)
            ->post(route('navigation.store'), [
                'name' => 'Root from null parent',
                'url' => '/root',
                'parent_id' => null,
                'is_active' => true,
                'extra_attributes' => [],
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('navigation', [
            'name' => 'Root from null parent',
            'url' => '/root',
            'parent_id' => 0,
        ]);
    });

    test('non-divider navigation requires name', function (): void {
        asUser($this->admin)
            ->post(route('navigation.store'), [
                'name' => '',
                'url' => '/missing-name',
                'parent_id' => 0,
                'is_active' => true,
                'extra_attributes' => ['type' => 'link'],
            ])
            ->assertStatus(302)
            ->assertSessionHasErrors(['name']);
    });
});

describe('footer navigation', function (): void {
    test('index exposes the footer tree separately from the header tree', function (): void {
        $footerRoot = Navigation::factory()->create([
            'name' => 'Footer column',
            'url' => '#',
            'parent_id' => 0,
            'lang' => 'lt',
            'extra_attributes' => ['location' => 'footer', 'type' => 'heading'],
        ]);

        $response = asUser($this->admin)->get(route('navigation.index'));

        $response->assertStatus(200)->assertInertia(fn (Assert $page) => $page->has('footerNavigation'));

        $footerIds = collect($response->viewData('page')['props']['footerNavigation'])->pluck('id');
        $headerIds = collect($response->viewData('page')['props']['navigation'])->pluck('id');

        expect($footerIds)->toContain($footerRoot->id)
            ->and($headerIds)->not->toContain($footerRoot->id);
    });

    test('creating a footer column stores its location and forces the heading type', function (): void {
        asUser($this->admin)
            ->post(route('navigation.store'), [
                'name' => 'Footer column',
                'url' => '',
                'parent_id' => 0,
                'lang' => 'lt',
                'is_active' => true,
                'extra_attributes' => ['location' => 'footer'],
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $column = Navigation::where('name', 'Footer column')->firstOrFail();

        expect($column->extra_attributes)->toMatchArray([
            'location' => 'footer',
            'type' => 'heading',
        ]);
    });

    test('a footer column may be saved without a URL — it renders as plain text', function (): void {
        asUser($this->admin)
            ->post(route('navigation.store'), [
                'name' => 'Text-only heading',
                'parent_id' => 0,
                'lang' => 'lt',
                'is_active' => true,
                'extra_attributes' => ['location' => 'footer'],
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('navigation', ['name' => 'Text-only heading', 'url' => '']);
    });

    test('a footer link under a column is forced to the plain link type, even if the client sends something else', function (): void {
        $footerRoot = Navigation::factory()->create([
            'parent_id' => 0,
            'lang' => 'lt',
            'extra_attributes' => ['location' => 'footer', 'type' => 'heading'],
        ]);

        asUser($this->admin)
            ->post(route('navigation.store'), [
                'name' => 'Footer link',
                'url' => '/footer-link',
                'parent_id' => $footerRoot->id,
                'lang' => 'lt',
                'is_active' => true,
                'extra_attributes' => ['location' => 'footer', 'type' => 'card'],
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $link = Navigation::where('name', 'Footer link')->firstOrFail();
        expect($link->extra_attributes['type'])->toBe('link');
    });

    test('a footer link still requires a URL', function (): void {
        $footerRoot = Navigation::factory()->create([
            'parent_id' => 0,
            'lang' => 'lt',
            'extra_attributes' => ['location' => 'footer', 'type' => 'heading'],
        ]);

        asUser($this->admin)
            ->post(route('navigation.store'), [
                'name' => 'Footer link',
                'url' => '',
                'parent_id' => $footerRoot->id,
                'lang' => 'lt',
                'is_active' => true,
                'extra_attributes' => ['location' => 'footer'],
            ])
            ->assertSessionHasErrors(['url']);
    });

    test('a 5th footer column is rejected', function (): void {
        Navigation::factory()->count(4)->create([
            'parent_id' => 0,
            'lang' => 'lt',
            'extra_attributes' => ['location' => 'footer', 'type' => 'heading'],
        ]);

        asUser($this->admin)
            ->post(route('navigation.store'), [
                'name' => 'One too many',
                'parent_id' => 0,
                'lang' => 'lt',
                'is_active' => true,
                'extra_attributes' => ['location' => 'footer'],
            ])
            ->assertSessionHasErrors(['extra_attributes.location']);
    });

    test('the 5th column check ignores the row being updated', function (): void {
        $columns = Navigation::factory()->count(4)->create([
            'parent_id' => 0,
            'lang' => 'lt',
            'extra_attributes' => ['location' => 'footer', 'type' => 'heading'],
        ]);

        asUser($this->admin)
            ->patch(route('navigation.update', $columns->first()), [
                'name' => 'Renamed column',
                'url' => '',
                'parent_id' => 0,
                'lang' => 'lt',
                'is_active' => true,
                'extra_attributes' => ['location' => 'footer'],
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('navigation', ['id' => $columns->first()->id, 'name' => 'Renamed column']);
    });

    test('create page scopes parentElements to footer columns only when creating a footer link', function (): void {
        $footerRoot = Navigation::factory()->create([
            'parent_id' => 0,
            'lang' => 'lt',
            'extra_attributes' => ['location' => 'footer', 'type' => 'heading'],
        ]);

        $response = asUserWithInertia($this->admin)
            ->get(route('navigation.create', ['parent_id' => $footerRoot->id]))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->where('location', 'footer'));

        $parentIds = collect($response->viewData('page')['props']['parentElements'])->pluck('id');

        expect($parentIds)->toContain($footerRoot->id)
            ->and($parentIds)->not->toContain($this->navigation->id);
    });

    test('edit page scopes parentElements to the item\'s own menu location', function (): void {
        $footerRoot = Navigation::factory()->create(['parent_id' => 0, 'lang' => 'lt', 'extra_attributes' => ['location' => 'footer', 'type' => 'heading']]);
        $footerLink = Navigation::factory()->create(['parent_id' => $footerRoot->id, 'lang' => 'lt', 'extra_attributes' => ['location' => 'footer', 'type' => 'link']]);

        $response = asUser($this->admin)
            ->get(route('navigation.edit', $footerLink))
            ->assertStatus(200);

        $parentIds = collect($response->viewData('page')['props']['parentElements'])->pluck('id');

        expect($parentIds)->toContain($footerRoot->id)
            ->and($parentIds)->not->toContain($this->navigation->id);
    });
});

describe('navigation ordering functionality', function (): void {
    beforeEach(function (): void {
        // Create a navigation structure for testing
        $this->parentNav = Navigation::factory()->create([
            'name' => 'Parent Navigation',
            'parent_id' => 0,
            'order' => 1,
        ]);

        $this->childNav1 = Navigation::factory()->create([
            'name' => 'Child 1',
            'parent_id' => $this->parentNav->id,
            'order' => 1,
            'extra_attributes' => ['column' => 1],
        ]);

        $this->childNav2 = Navigation::factory()->create([
            'name' => 'Child 2',
            'parent_id' => $this->parentNav->id,
            'order' => 2,
            'extra_attributes' => ['column' => 1],
        ]);
    });

    test('can update navigation order', function (): void {
        $orderData = [
            'navigation' => [
                [
                    'id' => $this->parentNav->id,
                    'links' => [
                        [
                            ['id' => $this->childNav2->id], // Child 2 first
                            ['id' => $this->childNav1->id], // Child 1 second
                        ],
                    ],
                ],
            ],
        ];

        asUser($this->admin)
            ->post(route('navigation.updateOrder'), $orderData)
            ->assertStatus(302)
            ->assertSessionHas('success');

        $child2 = Navigation::find($this->childNav2->id);
        $child1 = Navigation::find($this->childNav1->id);

        expect($child2->order)->toBeLessThan($child1->order);
    });

    test('saving an item moves only that item within its column', function (int $after, array $expected): void {
        $root = Navigation::factory()->create(['parent_id' => 0, 'lang' => 'lt']);
        $make = fn (string $name, int $order, int $column = 1) => Navigation::factory()->create([
            'name' => $name, 'url' => '/x', 'parent_id' => $root->id, 'lang' => 'lt', 'order' => $order,
            'extra_attributes' => ['type' => 'link', 'column' => $column],
        ]);
        [$first, , $third] = [$make('A', 1), $make('B', 2), $make('C', 3)];
        $other = $make('Other column', 7, 2);

        asUser($this->admin)->patch(route('navigation.update', $third), [
            'name' => 'C', 'url' => '/x', 'parent_id' => $root->id,
            'extra_attributes' => ['type' => 'link', 'column' => 1],
            'after_id' => $after === 0 ? 0 : $first->id,
        ])->assertSessionHasNoErrors();

        expect(Navigation::where('parent_id', $root->id)->whereKeyNot($other->id)->orderBy('order')->pluck('name')->all())->toBe($expected)
            ->and($other->fresh()->order)->toBe(7);
    })->with([
        'first' => [0, ['C', 'A', 'B']],
        'after another item' => [1, ['A', 'C', 'B']],
    ]);

    test('a new item can be placed among the existing ones', function (): void {
        $root = Navigation::factory()->create(['parent_id' => 0, 'lang' => 'lt']);
        Navigation::factory()->create(['name' => 'A', 'parent_id' => $root->id, 'lang' => 'lt', 'order' => 1, 'extra_attributes' => ['type' => 'link']]);

        asUser($this->admin)->post(route('navigation.store'), [
            'name' => 'New', 'url' => '/x', 'parent_id' => $root->id, 'extra_attributes' => ['type' => 'link'], 'after_id' => 0,
        ])->assertSessionHasNoErrors();

        expect(Navigation::where('parent_id', $root->id)->orderBy('order')->pluck('name')->all())->toBe(['New', 'A']);
    });

    test('an item cannot be placed behind one from another menu', function (): void {
        [$root, $otherRoot] = Navigation::factory()->count(2)->create(['parent_id' => 0, 'lang' => 'lt'])->all();
        $item = Navigation::factory()->create(['name' => 'Kept', 'parent_id' => $root->id, 'lang' => 'lt', 'order' => 4, 'extra_attributes' => ['type' => 'link']]);
        $stranger = Navigation::factory()->create(['parent_id' => $otherRoot->id, 'lang' => 'lt', 'extra_attributes' => ['type' => 'link']]);

        asUser($this->admin)->patch(route('navigation.update', $item), [
            'name' => 'Changed', 'url' => '/x', 'parent_id' => $root->id, 'extra_attributes' => ['type' => 'link'], 'after_id' => $stranger->id,
        ])->assertSessionHasErrors('after_id');

        expect($item->fresh())->name->toBe('Kept')->order->toBe(4);
    });

    test('updateOrder moves a link into a different column without colliding with the other column', function (): void {
        // Both children start in column 1; move child 2 to column 2 while child 1 stays —
        // `links` position 0 is column 1, position 1 is column 2.
        $orderData = [
            'navigation' => [
                [
                    'id' => $this->parentNav->id,
                    'links' => [
                        [
                            ['id' => $this->childNav1->id],
                        ],
                        [
                            ['id' => $this->childNav2->id],
                        ],
                    ],
                ],
            ],
        ];

        asUser($this->admin)
            ->post(route('navigation.updateOrder'), $orderData)
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->childNav1->refresh();
        $this->childNav2->refresh();

        expect($this->childNav1->extra_attributes['column'])->toBe(1)
            ->and($this->childNav2->extra_attributes['column'])->toBe(2)
            ->and($this->childNav1->order)->toBe(0)
            ->and($this->childNav2->order)->toBe(0); // order resets per column, so both can be first
    });

    test('updateOrder does not crash when a link has a null extra_attributes blob', function (): void {
        $navWithoutAttributes = Navigation::factory()->create([
            'parent_id' => $this->parentNav->id,
            'order' => 3,
            'extra_attributes' => null,
        ]);

        asUser($this->admin)
            ->post(route('navigation.updateOrder'), [
                'navigation' => [
                    [
                        'id' => $this->parentNav->id,
                        'links' => [
                            [], // column 1 empty
                            [['id' => $navWithoutAttributes->id]], // column 2
                        ],
                    ],
                ],
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $navWithoutAttributes->refresh();
        expect($navWithoutAttributes->extra_attributes['column'])->toBe(2);
    });

    test('updateOrder refuses a child from another root without changing any positions', function (): void {
        $otherRoot = $this->navigation;
        $otherChild = Navigation::factory()->create([
            'parent_id' => $otherRoot->id,
            'order' => 3,
            'extra_attributes' => ['column' => 3],
        ]);
        $positions = fn () => Navigation::withTrashed()->orderBy('id')->get()
            ->mapWithKeys(fn (Navigation $item) => [$item->id => [
                'parent_id' => $item->parent_id,
                'order' => $item->order,
                'column' => $item->extra_attributes['column'] ?? null,
            ]])->all();
        $before = $positions();

        asUser($this->admin)->post(route('navigation.updateOrder'), [
            'navigation' => [
                [
                    'id' => $this->parentNav->id,
                    'links' => [
                        [],
                        [['id' => $this->childNav1->id], ['id' => $otherChild->id]],
                    ],
                ],
            ],
        ])->assertForbidden();

        expect($positions())->toBe($before);
    });

    test('updateOrder rejects more than 3 columns', function (): void {
        asUser($this->admin)
            ->post(route('navigation.updateOrder'), [
                'navigation' => [
                    [
                        'id' => $this->parentNav->id,
                        'links' => [
                            [['id' => $this->childNav1->id]],
                            [],
                            [],
                            [['id' => $this->childNav2->id]],
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors(['navigation.0.links']);
    });

    test('updateOrder rejects a soft-deleted link id', function (): void {
        $this->childNav1->delete();

        asUser($this->admin)
            ->post(route('navigation.updateOrder'), [
                'navigation' => [
                    [
                        'id' => $this->parentNav->id,
                        'links' => [
                            [['id' => $this->childNav1->id]],
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors(['navigation.0.links.0.0.id']);
    });
});

describe('hierarchy integrity and restore', function (): void {
    test('restoring a trashed child restores its trashed ancestors without restoring siblings and clears the cache', function (): void {
        $root = Navigation::factory()->create(['parent_id' => 0, 'lang' => 'lt']);
        $mid = Navigation::factory()->create(['parent_id' => $root->id, 'lang' => 'lt']);
        $child = Navigation::factory()->create(['parent_id' => $mid->id, 'lang' => 'lt']);
        $sibling = Navigation::factory()->create(['parent_id' => $root->id, 'lang' => 'lt']);

        $root->delete();

        $cache = Cache::store();
        $cache->put('navigation:public:lt', 'cached', 60);

        asUser($this->admin)
            ->patch(route('navigation.restore', $child))
            ->assertRedirect();

        expect($child->fresh()->trashed())->toBeFalse()
            ->and($mid->fresh()->trashed())->toBeFalse()
            ->and($root->fresh()->trashed())->toBeFalse()
            ->and(Navigation::withTrashed()->find($sibling->id)->trashed())->toBeTrue()
            ->and($cache->has('navigation:public:lt'))->toBeFalse();
    });

    test('restoring a navigation item in a parent cycle terminates cleanly and clears the cache', function (): void {
        $first = Navigation::factory()->create(['parent_id' => 0, 'lang' => 'lt']);
        $second = Navigation::factory()->create(['parent_id' => $first->id, 'lang' => 'lt']);
        $first->update(['parent_id' => $second->id]);

        Navigation::query()->whereIn('id', [$first->id, $second->id])->update(['deleted_at' => now()]);

        $cache = Cache::store();
        $cache->put('navigation:public:lt', 'cached', 60);

        $first->refresh()->restore();

        expect($first->fresh()->trashed())->toBeFalse()
            ->and($second->fresh()->trashed())->toBeFalse()
            ->and($cache->has('navigation:public:lt'))->toBeFalse();
    });

    test('rejects invalid parent_id targets on create and update', function (): void {
        $trashedRoot = Navigation::factory()->create(['parent_id' => 0, 'lang' => 'lt']);
        $trashedRoot->delete();
        $child = Navigation::factory()->create(['parent_id' => $this->navigation->id, 'lang' => 'lt']);
        $footerRoot = Navigation::factory()->create([
            'parent_id' => 0,
            'lang' => 'lt',
            'extra_attributes' => ['location' => 'footer', 'type' => 'heading'],
        ]);
        $englishRoot = Navigation::factory()->create(['parent_id' => 0, 'lang' => 'en']);

        foreach ([999999, $trashedRoot->id, $child->id, $footerRoot->id] as $badParentId) {
            asUser($this->admin)
                ->post(route('navigation.store'), [
                    'name' => 'Invalid child',
                    'url' => '/invalid',
                    'parent_id' => $badParentId,
                    'lang' => 'lt',
                    'is_active' => true,
                    'extra_attributes' => ['location' => 'header', 'type' => 'link'],
                ])
                ->assertSessionHasErrors('parent_id');
        }

        foreach ([$child->id, $englishRoot->id] as $badParentId) {
            asUser($this->admin)
                ->patch(route('navigation.update', $child), [
                    'name' => 'Updated child',
                    'url' => '/updated',
                    'parent_id' => $badParentId,
                    'is_active' => true,
                    'extra_attributes' => ['location' => 'header', 'type' => 'link'],
                ])
                ->assertSessionHasErrors('parent_id');
        }
    });

    test('allows saving an item already nested deeper when its parent_id stays unchanged', function (): void {
        $child = Navigation::factory()->create(['parent_id' => $this->navigation->id, 'lang' => 'lt']);
        $otherChild = Navigation::factory()->create(['parent_id' => $this->navigation->id, 'lang' => 'lt']);
        $grandchild = Navigation::factory()->create(['parent_id' => $child->id, 'lang' => 'lt']);

        asUser($this->admin)
            ->patch(route('navigation.update', $grandchild), [
                'name' => 'Still nested',
                'url' => '/still-nested',
                'parent_id' => $child->id,
                'is_active' => true,
                'extra_attributes' => ['location' => 'header', 'type' => 'link'],
            ])
            ->assertSessionHasNoErrors();

        expect($grandchild->fresh()->name)->toBe('Still nested');

        asUser($this->admin)
            ->patch(route('navigation.update', $grandchild), [
                'name' => 'Reparented deeper',
                'url' => '/reparented',
                'parent_id' => $otherChild->id,
                'is_active' => true,
                'extra_attributes' => ['location' => 'header', 'type' => 'link'],
            ])
            ->assertSessionHasErrors('parent_id');
    });

    test('footer column limit uses the edited item\'s own language when lang is omitted', function (): void {
        $ltColumns = Navigation::factory()->count(4)->create([
            'parent_id' => 0,
            'lang' => 'lt',
            'extra_attributes' => ['location' => 'footer', 'type' => 'heading'],
        ]);
        $enColumn = Navigation::factory()->create([
            'parent_id' => 0,
            'lang' => 'en',
            'extra_attributes' => ['location' => 'footer', 'type' => 'heading'],
        ]);

        asUser($this->admin)
            ->patch(route('navigation.update', $enColumn), [
                'name' => 'Renamed EN column',
                'url' => '',
                'parent_id' => 0,
                'is_active' => true,
                'extra_attributes' => ['location' => 'footer'],
            ])
            ->assertSessionHasNoErrors();

        expect($enColumn->fresh()->name)->toBe('Renamed EN column');

        $ltColumns->each->delete();
        Navigation::factory()->count(3)->create([
            'parent_id' => 0,
            'lang' => 'en',
            'extra_attributes' => ['location' => 'footer', 'type' => 'heading'],
        ]);
        $enLink = Navigation::factory()->create([
            'parent_id' => $enColumn->id,
            'lang' => 'en',
            'extra_attributes' => ['location' => 'footer', 'type' => 'link'],
        ]);

        asUser($this->admin)
            ->patch(route('navigation.update', $enLink), [
                'name' => 'Fifth EN column',
                'url' => '',
                'parent_id' => 0,
                'is_active' => true,
                'extra_attributes' => ['location' => 'footer'],
            ])
            ->assertSessionHasErrors('extra_attributes.location');
    });

    test('changing a root\'s language updates its descendants too', function (): void {
        $root = Navigation::factory()->create(['parent_id' => 0, 'lang' => 'lt']);
        $liveChild = Navigation::factory()->create(['parent_id' => $root->id, 'lang' => 'lt']);
        $trashedChild = Navigation::factory()->create(['parent_id' => $root->id, 'lang' => 'lt']);
        $trashedChild->delete();

        asUser($this->admin)
            ->patch(route('navigation.update', $root), [
                'name' => $root->name,
                'url' => $root->url,
                'parent_id' => 0,
                'lang' => 'en',
                'is_active' => true,
                'extra_attributes' => [],
            ])
            ->assertSessionHasNoErrors();

        expect($root->fresh()->lang)->toBe('en')
            ->and($liveChild->fresh()->lang)->toBe('en')
            ->and(Navigation::withTrashed()->find($trashedChild->id)->lang)->toBe('en');
    });
});
