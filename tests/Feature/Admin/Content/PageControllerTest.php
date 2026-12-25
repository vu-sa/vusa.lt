<?php

use App\Enums\TenantType;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Page;
use App\Models\PublicUrl;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

    $this->page = Page::factory()->for($this->tenant)->create([
        'title' => 'Test puslapis',
        'permalink' => 'test-page',
        'lang' => 'lt',
    ]);
});

test('creation falls back to an accessible page when the editor is forbidden', function (bool $canRead, string $destination): void {
    $actor = makeUser($this->tenant);
    $actor->givePermissionTo('pages.create.padalinys');
    if ($canRead) {
        $actor->givePermissionTo('pages.read.padalinys');
    }
    $data = getControllerTestData('Page')['valid'];
    $data['title'] = 'Sukurtas puslapis';
    $data['tenant_id'] = $this->tenant->id;

    asUser($actor)->post(route('pages.store'), $data)
        ->assertRedirectToRoute($destination)->assertSessionHas('success')->assertSessionHasNoErrors();

    $created = Page::where('title', $data['title'])->sole();
    expect($actor->can('update', $created))->toBeFalse();
    asUser($actor)->get(route($destination))->assertOk();
})->with([
    'read access returns to the list' => [true, 'pages.index'],
    'create-only access returns to the dashboard' => [false, 'dashboard'],
]);

describe('unauthorized access', function (): void {
    test('cannot access index page', function (): void {
        asUser($this->user)
            ->get(route('pages.index'))
            ->assertStatus(403);
    });

    test('cannot access create page', function (): void {
        asUser($this->user)
            ->get(route('pages.create'))
            ->assertStatus(403);
    });

    test('cannot store page', function (): void {
        $validData = getControllerTestData('Page')['valid'];
        $validData['tenant_id'] = $this->tenant->id;

        asUser($this->user)
            ->post(route('pages.store'), $validData)
            ->assertStatus(403);
    });

    test('cannot access edit page', function (): void {
        asUser($this->user)
            ->get(route('pages.edit', $this->page))
            ->assertStatus(403);
    });

    test('cannot update page', function (): void {
        $updateData = getControllerTestData('Page')['valid'];
        $updateData['tenant_id'] = $this->tenant->id;

        asUser($this->user)
            ->patch(route('pages.update', $this->page), $updateData)
            ->assertStatus(403);
    });

    test('cannot delete page', function (): void {
        asUser($this->user)
            ->delete(route('pages.destroy', $this->page))
            ->assertStatus(403);
    });
});

describe('authorized access', function (): void {
    test('can access index page', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('pages.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Content/IndexPages')
                ->has('deletedCount')
                // Live rows come from Typesense; the page never ships them.
                ->missing('pages')
            );
    });

    test('offers only the homepages the viewer may edit, not every unit they hold a duty in', function (): void {
        $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->where('type', TenantType::Padalinys)->firstOrFail();
        $this->admin->duties()->attach(
            Duty::factory()->for(Institution::factory()->for($otherTenant))->create(),
            ['start_date' => now()->subDay()],
        );

        asUser($this->admin->fresh())
            ->get(route('pages.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.tenants', fn ($tenants) => collect($tenants)->contains('id', $otherTenant->id))
                ->has('homepageTenants', 1)
                ->where('homepageTenants.0.id', $this->tenant->id)
            );
    });

    test('can access create page', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('pages.create'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Content/CreatePage')
                ->has('tenants')
                ->has('assignableTenants', 1)
                ->where('assignableTenants.0.id', $this->tenant->id)
            );
    });

    test('can store page with valid data', function (): void {
        $validData = getControllerTestData('Page')['valid'];
        $validData['title'] = 'Sukurtas puslapis';
        $validData['tenant_id'] = $this->tenant->id;

        $response = asUser($this->admin)
            ->post(route('pages.store'), $validData)
            ->assertStatus(302)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        // The permalink is no longer client-supplied — the server derives it from the title
        // (GenerateUniqueSlug), so this asserts what it actually generates, not a fixed literal.
        $this->assertDatabaseHas('pages', [
            'title' => $validData['title'],
            'permalink' => Str::slug($validData['title']),
            'lang' => $validData['lang'],
            'is_active' => $validData['is_active'],
            'tenant_id' => $this->tenant->id,
        ]);

        $created = Page::where('title', $validData['title'])->sole();
        $response->assertRedirectToRoute('pages.edit', $created)->assertSessionHas('success');
        asUser($this->admin)->get(route('pages.edit', $created))->assertOk();
    });

    test('cannot store page with invalid data', function (): void {
        $invalidData = getControllerTestData('Page')['invalid'];
        $invalidData['tenant_id'] = $this->tenant->id;

        asUser($this->admin)
            ->post(route('pages.store'), $invalidData)
            ->assertStatus(302)
            ->assertSessionHasErrors(getControllerValidationErrors('Page'));
    });

    test('can access edit page', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('pages.edit', $this->page))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Content/EditPage')
                ->has('page')
                ->where('page.id', $this->page->id)
                ->has('tenants')
            );
    });

    test('can update page with valid data', function (): void {
        $updateData = getControllerTestData('Page')['valid'];
        $updateData['title'] = 'Atnaujintas puslapis';
        $updateData['tenant_id'] = $this->tenant->id;

        asUser($this->admin)
            ->patch(route('pages.update', $this->page), $updateData)
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pages', [
            'id' => $this->page->id,
            'title' => 'Atnaujintas puslapis',
        ]);
    });

    test('show_table_of_contents round-trips through store and update', function (): void {
        $validData = getControllerTestData('Page')['valid'];
        $validData['tenant_id'] = $this->tenant->id;
        $validData['show_table_of_contents'] = false;

        asUser($this->admin)
            ->post(route('pages.store'), $validData)
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pages', [
            'permalink' => Str::slug($validData['title']),
            'show_table_of_contents' => false,
        ]);

        // $this->page was created without an explicit value, so it holds the DB
        // default (true) — flipping it to false is the meaningful transition to assert.
        $updateData = getControllerTestData('Page')['valid'];
        $updateData['tenant_id'] = $this->tenant->id;
        $updateData['show_table_of_contents'] = false;

        asUser($this->admin)
            ->patch(route('pages.update', $this->page), $updateData)
            ->assertStatus(302);

        $this->assertDatabaseHas('pages', [
            'id' => $this->page->id,
            'show_table_of_contents' => false,
        ]);
    });

    test('show_breadcrumbs round-trips through store and update', function (): void {
        $validData = getControllerTestData('Page')['valid'];
        $validData['tenant_id'] = $this->tenant->id;
        $validData['show_breadcrumbs'] = false;

        asUser($this->admin)
            ->post(route('pages.store'), $validData)
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pages', [
            'permalink' => Str::slug($validData['title']),
            'show_breadcrumbs' => false,
        ]);

        // $this->page was created without an explicit value, so it holds the DB
        // default (true) — flipping it to false is the meaningful transition to assert.
        $updateData = getControllerTestData('Page')['valid'];
        $updateData['tenant_id'] = $this->tenant->id;
        $updateData['show_breadcrumbs'] = false;

        asUser($this->admin)
            ->patch(route('pages.update', $this->page), $updateData)
            ->assertStatus(302);

        $this->assertDatabaseHas('pages', [
            'id' => $this->page->id,
            'show_breadcrumbs' => false,
        ]);
    });

    test('cannot update page with invalid data', function (): void {
        $invalidData = getControllerTestData('Page')['invalid'];
        $invalidData['tenant_id'] = $this->tenant->id;

        asUser($this->admin)
            ->patch(route('pages.update', $this->page), $invalidData)
            ->assertStatus(302)
            ->assertSessionHasErrors(['title', 'content.parts', 'lang', 'is_active']);

        // Original data should remain unchanged
        $this->assertDatabaseHas('pages', [
            'id' => $this->page->id,
            'title' => $this->page->title,
        ]);
    });

    test('can delete page', function (): void {
        asUser($this->admin)
            ->delete(route('pages.destroy', $this->page))
            ->assertStatus(302)
            ->assertRedirect(route('pages.index'))
            ->assertSessionHas('info');

        $this->assertSoftDeleted('pages', [
            'id' => $this->page->id,
        ]);
    });
});

describe('filtering and search', function (): void {
    beforeEach(function (): void {
        // Create additional pages for testing
        Page::factory()->for($this->tenant)->create([
            'title' => 'Another page',
            'permalink' => 'another-page',
            'lang' => 'en',
        ]);
    });

    // The live list is searched in Typesense; the database only answers for the trash.
    test('can search the trashed pages by title', function (): void {
        Page::query()->each(fn (Page $page) => $page->delete());

        asUser($this->admin)
            ->getJson(route('api.v1.admin.trash.index', ['collection' => 'pages', 'search' => 'Another']))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.title', 'Another page');
    });

    test('can filter the trashed pages by language', function (): void {
        Page::query()->each(fn (Page $page) => $page->delete());

        $items = collect(asUser($this->admin)
            ->getJson(route('api.v1.admin.trash.index', ['collection' => 'pages', 'filters' => json_encode(['lang' => ['en']])]))
            ->assertOk()
            ->json('data.items'));

        expect($items)->not->toBeEmpty()
            ->and($items->every(fn (array $page): bool => $page['lang'] === 'en'))->toBeTrue();
    });
});

describe('edge cases and business logic', function (): void {
    test('a colliding title within the same tenant gets a suffixed permalink instead of a validation error', function (): void {
        // An existing page already occupies the exact slug the new title would produce, so this
        // forces a genuine collision (unlike $this->page, whose 'test-page' permalink was set
        // explicitly by its factory and doesn't itself match Str::slug('Test puslapis')).
        Page::factory()->for($this->tenant)->create(['permalink' => 'test-puslapis']);

        $duplicateData = getControllerTestData('Page')['valid'];
        $duplicateData['title'] = 'Test puslapis';
        $duplicateData['tenant_id'] = $this->tenant->id;

        asUser($this->admin)
            ->post(route('pages.store'), $duplicateData)
            ->assertStatus(302)
            ->assertSessionDoesntHaveErrors('permalink')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pages', [
            'title' => 'Test puslapis',
            'permalink' => 'test-puslapis-2',
            'tenant_id' => $this->tenant->id,
        ]);
    });

    test('the same title-derived permalink can exist in two different tenants', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();

        // Created directly (not through the controller): a non-super-admin actor's own tenant
        // always wins regardless of a submitted tenant_id, so this is the only way to seed a
        // colliding slug in a tenant $this->admin doesn't belong to.
        Page::factory()->for($otherTenant)->create(['permalink' => 'test-puslapis']);

        $validData = getControllerTestData('Page')['valid'];
        $validData['tenant_id'] = $this->tenant->id;

        asUser($this->admin)
            ->post(route('pages.store'), $validData)
            ->assertStatus(302)
            ->assertRedirectToRoute('pages.edit', Page::query()->latest('id')->firstOrFail())
            ->assertSessionHas('success');

        // Scoped per tenant: the other tenant's identical slug doesn't force a suffix here.
        $this->assertDatabaseHas('pages', [
            'permalink' => Str::slug($validData['title']),
            'tenant_id' => $this->tenant->id,
        ]);
        $this->assertDatabaseHas('pages', [
            'permalink' => 'test-puslapis',
            'tenant_id' => $otherTenant->id,
        ]);
    });

    test('can update page permalink', function (): void {
        $updateData = getControllerTestData('Page')['valid'];
        $updateData['permalink'] = 'updated-permalink';
        $updateData['tenant_id'] = $this->tenant->id;

        asUser($this->admin)
            ->patch(route('pages.update', $this->page), $updateData)
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pages', [
            'id' => $this->page->id,
            'permalink' => 'updated-permalink',
        ]);
    });

    test('page handles special characters in content', function (): void {
        $specialCharsData = getControllerTestData('Page')['valid'];
        $specialCharsData['title'] = 'Puslapis su šiaudiniais žodžiais';
        $specialCharsData['content'] = [
            'parts' => [
                [
                    'type' => 'tiptap',
                    'json_content' => [
                        'type' => 'doc',
                        'content' => [
                            [
                                'type' => 'paragraph',
                                'content' => [
                                    ['type' => 'text', 'text' => 'Turinys su šiaudiniais žodžiais'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
        $specialCharsData['tenant_id'] = $this->tenant->id;

        asUser($this->admin)
            ->post(route('pages.store'), $specialCharsData)
            ->assertStatus(302)
            ->assertRedirectToRoute('pages.edit', Page::query()->latest('id')->firstOrFail());

        // Str::slug transliterates Lithuanian diacritics on its own — no explicit permalink needed.
        $this->assertDatabaseHas('pages', [
            'title' => 'Puslapis su šiaudiniais žodžiais',
            'permalink' => 'puslapis-su-siaudiniais-zodziais',
        ]);
    });
});

describe('content part width validation', function (): void {
    test('accepts a valid options.width value', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'width-valid-'.time();
        $data['content']['parts'][0]['options'] = ['width' => 'wide'];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionDoesntHaveErrors();
    });

    test('rejects an invalid options.width value', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'width-invalid-'.time();
        $data['content']['parts'][0]['options'] = ['width' => 'gigantic'];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionHasErrors(['content.parts.0.options.width']);
    });

    test('rejects a non-array options value', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'width-scalar-'.time();
        $data['content']['parts'][0]['options'] = 'not-an-array';

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionHasErrors(['content.parts.0.options']);
    });

    test('accepts plain presentation with its own padding', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'presentation-valid-'.time();
        $data['content']['parts'][0]['options'] = ['presentation' => 'plain', 'plainPadding' => 'compact'];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionDoesntHaveErrors();
    });

    test('rejects an invalid options.presentation value', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'presentation-invalid-'.time();
        $data['content']['parts'][0]['options'] = ['presentation' => 'huge'];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionHasErrors(['content.parts.0.options.presentation']);
    });

    test('rejects the removed emphasis presentation', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'presentation-emphasis-'.time();
        $data['content']['parts'][0]['options'] = ['presentation' => 'emphasis'];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionHasErrors(['content.parts.0.options.presentation']);
    });

    test('rejects an invalid plain padding value', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'plain-padding-invalid-'.time();
        $data['content']['parts'][0]['options'] = ['presentation' => 'plain', 'plainPadding' => 'huge'];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionHasErrors(['content.parts.0.options.plainPadding']);
    });

    test('accepts a section block with wraps/inner options', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'section-valid-'.time();
        $data['content']['parts'][] = [
            'type' => 'section',
            'json_content' => [],
            'options' => ['title' => 'Skyrius', 'wraps' => 'following', 'inner' => 'wide'],
        ];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionDoesntHaveErrors();
    });

    test('rejects an invalid section wraps value', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'section-invalid-'.time();
        $data['content']['parts'][] = [
            'type' => 'section',
            'json_content' => [],
            'options' => ['wraps' => 'everything'],
        ];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionHasErrors(['content.parts.1.options.wraps']);
    });

    test('accepts a content-grid with verticalAlign', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'grid-align-valid-'.time();
        $data['content']['parts'][] = [
            'type' => 'content-grid',
            'json_content' => [],
            'options' => ['verticalAlign' => 'center'],
        ];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionDoesntHaveErrors();
    });

    test('rejects an invalid content-grid verticalAlign value', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'grid-align-invalid-'.time();
        $data['content']['parts'][] = [
            'type' => 'content-grid',
            'json_content' => [],
            'options' => ['verticalAlign' => 'top'],
        ];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionHasErrors(['content.parts.1.options.verticalAlign']);
    });

    test('accepts a manual link-list link with an imageUrl', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'link-image-valid-'.time();
        $data['content']['parts'][] = [
            'type' => 'link-list',
            'json_content' => ['links' => [['title' => 'Nuoroda', 'url' => 'https://vusa.lt', 'imageUrl' => '/uploads/foto.png']]],
            'options' => ['source' => 'manual', 'style' => 'photo'],
        ];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionDoesntHaveErrors();
    });

    test('accepts event-list tenantLabelStyle', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'event-label-style-valid-'.time();
        $data['content']['parts'][] = [
            'type' => 'event-list',
            'json_content' => [],
            'options' => ['groupBy' => 'tenant', 'tenantLabelStyle' => 'faculty'],
        ];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionDoesntHaveErrors();
    });

    test('rejects an invalid event-list tenantLabelStyle value', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'event-label-style-invalid-'.time();
        $data['content']['parts'][] = [
            'type' => 'event-list',
            'json_content' => [],
            'options' => ['tenantLabelStyle' => 'medium'],
        ];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionHasErrors(['content.parts.1.options.tenantLabelStyle']);
    });

    test('accepts a text-box with a translatable title object', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'textbox-title-valid-'.time();
        $data['content']['parts'][] = [
            'type' => 'text-box',
            'json_content' => [],
            'options' => [
                'title' => ['lt' => 'Klausimas', 'en' => 'Question'],
                'placeholder' => ['lt' => 'Atsakyk...', 'en' => 'Answer...'],
                'isClosed' => true,
                'closedMessage' => ['lt' => 'Uždaryta', 'en' => 'Closed'],
            ],
        ];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionDoesntHaveErrors();
    });

    test('still accepts a plain string options.title for section chrome', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['tenant_id'] = $this->tenant->id;
        $data['permalink'] = 'textbox-string-title-valid-'.time();
        $data['content']['parts'][0]['options'] = ['title' => 'Paprastas pavadinimas'];

        asUser($this->admin)
            ->post(route('pages.store'), $data)
            ->assertStatus(302)
            ->assertSessionDoesntHaveErrors();
    });
});

describe('public URL history', function (): void {
    test('can delete a legacy public url', function (): void {
        $legacy = PublicUrl::factory()->create([
            'urlable_type' => $this->page->getMorphClass(),
            'urlable_id' => $this->page->id,
        ]);

        asUser($this->admin)
            ->delete(route('pages.publicUrls.destroy', [$this->page, $legacy]))
            ->assertStatus(302)
            ->assertSessionHas('info');

        $this->assertDatabaseMissing('public_urls', ['id' => $legacy->id]);
    });

    test('cannot delete a public url belonging to another page', function (): void {
        $otherPage = Page::factory()->for($this->tenant)->create();
        $foreign = PublicUrl::factory()->create([
            'urlable_type' => $otherPage->getMorphClass(),
            'urlable_id' => $otherPage->id,
        ]);

        asUser($this->admin)
            ->delete(route('pages.publicUrls.destroy', [$this->page, $foreign]))
            ->assertNotFound();

        $this->assertDatabaseHas('public_urls', ['id' => $foreign->id]);
    });

    test('user without update permission cannot delete a public url', function (): void {
        $legacy = PublicUrl::factory()->create([
            'urlable_type' => $this->page->getMorphClass(),
            'urlable_id' => $this->page->id,
        ]);

        asUser($this->user)
            ->delete(route('pages.publicUrls.destroy', [$this->page, $legacy]))
            ->assertStatus(403);

        $this->assertDatabaseHas('public_urls', ['id' => $legacy->id]);
    });

    test('cannot claim a permalink another page has already retired', function (): void {
        // 'lang' set explicitly: a freshly-created model's lang attribute isn't hydrated from
        // the column's DB default until refreshed, and the legacy-write guard in Page::booted()
        // requires it — see NewsController::update()'s equivalent regression test.
        $original = Page::factory()->for($this->tenant)->create(['permalink' => 'the-original-slug', 'lang' => 'lt']);
        // Retires 'the-original-slug' into public_urls, owned by $original.
        $original->update(['permalink' => 'moved-on']);

        $updateData = getControllerTestData('Page')['valid'];
        $updateData['permalink'] = 'the-original-slug';
        $updateData['tenant_id'] = $this->tenant->id;

        asUser($this->admin)
            ->patch(route('pages.update', $this->page), $updateData)
            ->assertStatus(302)
            ->assertSessionHasErrors(['permalink']);

        $this->assertDatabaseMissing('pages', ['id' => $this->page->id, 'permalink' => 'the-original-slug']);
    });

    test('a page can re-adopt its own retired permalink', function (): void {
        $originalPermalink = $this->page->permalink;
        $this->page->update(['permalink' => 'went-away']);
        $this->page->refresh();

        $updateData = getControllerTestData('Page')['valid'];
        $updateData['permalink'] = $originalPermalink;
        $updateData['tenant_id'] = $this->tenant->id;

        asUser($this->admin)
            ->patch(route('pages.update', $this->page), $updateData)
            ->assertStatus(302)
            ->assertSessionDoesntHaveErrors('permalink');

        $this->assertDatabaseHas('pages', ['id' => $this->page->id, 'permalink' => $originalPermalink]);
    });
});

describe('tenant isolation', function (): void {
    beforeEach(function (): void {
        $this->otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->first();
        $this->otherPage = Page::factory()->for($this->otherTenant)->create();
        $this->otherAdmin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->otherTenant);
    });

    test('user only counts and sees trashed pages from their tenant', function (): void {
        $this->otherPage->delete();
        $this->page->delete();

        asUserWithInertia($this->admin)
            ->get(route('pages.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->where('deletedCount', 1));

        $ids = collect(asUser($this->admin)
            ->getJson(route('api.v1.admin.trash.index', ['collection' => 'pages']))
            ->assertOk()
            ->json('data.items'))->pluck('id');

        expect($ids)->toContain((string) $this->page->id)
            ->not->toContain((string) $this->otherPage->id);
    });

    test('cannot access other tenant page', function (): void {
        asUser($this->admin)
            ->get(route('pages.edit', $this->otherPage))
            ->assertStatus(403); // Authorization failure - cannot access other tenant's page
    });

    test('cannot update other tenant page', function (): void {
        $updateData = getControllerTestData('Page')['valid'];
        $updateData['tenant_id'] = $this->tenant->id;

        asUser($this->admin)
            ->patch(route('pages.update', $this->otherPage), $updateData)
            ->assertStatus(403); // Authorization failure - cannot update other tenant's page
    });
});

describe('bulk actions', function (): void {
    beforeEach(function (): void {
        $this->otherPage = Page::factory()->for($this->tenant)->create(['is_active' => true]);
        $this->page->update(['is_active' => true]);
    });

    test('bulk status unpublishes every selected page', function (): void {
        asUser($this->admin)
            ->patch(route('pages.bulkStatus'), ['ids' => [$this->page->id, $this->otherPage->id], 'published' => false])
            ->assertRedirect()
            ->assertSessionHas('success');

        expect($this->page->fresh()->is_active)->toBeFalse()
            ->and($this->otherPage->fresh()->is_active)->toBeFalse();
    });

    test('bulk status refuses the whole batch when one page is outside the actor\'s tenant', function (): void {
        $foreignTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();
        $foreignPage = Page::factory()->for($foreignTenant)->create(['is_active' => true]);

        asUser($this->admin)
            ->patch(route('pages.bulkStatus'), ['ids' => [$this->page->id, $foreignPage->id], 'published' => false])
            ->assertStatus(403);

        expect($this->page->fresh()->is_active)->toBeTrue()
            ->and($foreignPage->fresh()->is_active)->toBeTrue();
    });

    test('bulk status is forbidden without page permissions', function (): void {
        asUser($this->user)
            ->patch(route('pages.bulkStatus'), ['ids' => [$this->page->id], 'published' => false])
            ->assertStatus(403);
    });

    test('bulk status validates its payload', function (): void {
        asUser($this->admin)
            ->patch(route('pages.bulkStatus'), ['ids' => [], 'published' => true])
            ->assertSessionHasErrors('ids');

        asUser($this->admin)
            ->patch(route('pages.bulkStatus'), ['ids' => [999_999], 'published' => true])
            ->assertSessionHasErrors('ids.0');

        asUser($this->admin)
            ->patch(route('pages.bulkStatus'), ['ids' => [$this->page->id]])
            ->assertSessionHasErrors('published');
    });

    test('bulk delete soft-deletes every selected page', function (): void {
        asUser($this->admin)
            ->delete(route('pages.bulkDestroy'), ['ids' => [$this->page->id, $this->otherPage->id]])
            ->assertRedirect()
            ->assertSessionHas('info');

        $this->assertSoftDeleted('pages', ['id' => $this->page->id]);
        $this->assertSoftDeleted('pages', ['id' => $this->otherPage->id]);
    });

    test('bulk delete refuses the whole batch when one page is outside the actor\'s tenant', function (): void {
        $foreignTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();
        $foreignPage = Page::factory()->for($foreignTenant)->create();

        asUser($this->admin)
            ->delete(route('pages.bulkDestroy'), ['ids' => [$this->page->id, $foreignPage->id]])
            ->assertStatus(403);

        $this->assertNotSoftDeleted('pages', ['id' => $this->page->id]);
    });
});

test('page creation rejects an unsupported embed address', function (): void {
    $data = getControllerTestData('Page')['valid'];
    $data['tenant_id'] = $this->tenant->id;
    $data['title'] = 'Embed validation';
    $data['content']['parts'] = [[
        'type' => 'spotify-embed', 'json_content' => ['url' => 'https://example.org/show/abc'],
    ]];

    asUser($this->admin)->post(route('pages.store'), $data)
        ->assertSessionHasErrors('content.parts.0.json_content.url');

    expect(Page::where('title', 'Embed validation')->exists())->toBeFalse();
});

test('page creation keeps a supported audio embed address', function (): void {
    $data = getControllerTestData('Page')['valid'];
    $data['tenant_id'] = $this->tenant->id;
    $data['title'] = 'Audio page';
    $url = 'https://www.mixcloud.com/startfm/tiesiogiai-is-vu-sa/';
    $data['content']['parts'] = [[
        'type' => 'spotify-embed', 'json_content' => ['url' => $url],
    ]];

    asUser($this->admin)->post(route('pages.store'), $data)
        ->assertRedirect()->assertSessionHasNoErrors();

    $page = Page::where('title', 'Audio page')->sole();
    expect($page->content->parts->sole()->json_content['url'])->toBe($url);
});
