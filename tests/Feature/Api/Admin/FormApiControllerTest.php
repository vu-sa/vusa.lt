<?php

use App\Models\Form;
use App\Models\Tenant;
use App\Settings\FormSettings;
use App\Support\LocalizedRouteSlugs;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->first() ?? Tenant::factory()->create();

    $this->plainUser = makeUser($this->tenant);
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

    $this->form = Form::factory()->for($this->tenant)->create([
        'name' => ['lt' => 'Testinė forma', 'en' => 'Test form'],
        'path' => ['lt' => 'testine-forma'],
        'publish_time' => null,
    ]);
});

test('returns 403 to a user without form read access', function (): void {
    asUser($this->plainUser)
        ->getJson(route('api.v1.admin.forms.index'))
        ->assertForbidden();
});

test('returns paginated form collection contract for authorized user', function (): void {
    asUser($this->admin)
        ->getJson(route('api.v1.admin.forms.index', ['per_page' => 1]))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.per_page', 1)
        ->assertJsonPath('data.items.0.public_url', LocalizedRouteSlugs::route('registrationPage', ['registrationForm' => 'testine-forma'], 'lt'))
        ->assertJsonStructure(['data' => ['items', 'total', 'per_page', 'current_page', 'last_page']]);
});

test('filters forms by search query', function (): void {
    Form::factory()->for($this->tenant)->create([
        'name' => ['lt' => 'Ypatinga apklausa', 'en' => 'Special survey'],
    ]);

    asUser($this->admin)
        ->getJson(route('api.v1.admin.forms.index', ['search' => 'Ypatinga']))
        ->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.name.lt', 'Ypatinga apklausa');
});

test('marks only live, ordinary forms as embeddable', function (): void {
    app(FormSettings::class)->fill(['member_registration_form_id' => $this->form->id])->save();
    $ordinary = Form::factory()->for($this->tenant)->create();
    $rows = asUser(makeAdminUser())->getJson(route('api.v1.admin.forms.index', ['per_page' => 100]))->assertOk()->json('data.items');

    expect(collect($rows)->pluck('can.embed', 'id')->only([$this->form->id, $ordinary->id])->all())
        ->toEqual([$this->form->id => false, $ordinary->id => true]);
});

test('a form creator can create an embeddable form and receives the collection row', function (): void {
    $creator = makeTenantUserWithPermissions(['forms.create.padalinys'], $this->tenant);
    $closeTime = now()->addDay()->startOfSecond();

    $response = asUser($creator)->postJson(route('api.v1.admin.forms.store'), [
        'name' => ['lt' => 'Nauja apklausa', 'en' => 'New survey'],
        'path' => ['lt' => '', 'en' => null],
        'tenant_id' => $this->tenant->id,
        'close_time' => $closeTime->timestamp * 1000,
        'closed_message' => ['lt' => 'Ačiū', 'en' => 'Thank you'],
        'is_anonymous' => true,
        'form_fields' => [['type' => 'text', 'label' => ['lt' => 'Atsakymas', 'en' => 'Answer']]],
    ])->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.public_url', null)
        ->assertJsonPath('data.usages', [])
        ->assertJsonPath('data.can.view', false)
        ->assertJsonPath('data.is_anonymous', true);

    $form = Form::findOrFail($response->json('data.id'));
    expect($form->close_time->timestamp)->toBe($closeTime->timestamp)
        ->and($form->getTranslation('closed_message', 'en'))->toBe('Thank you')
        ->and($form->formFields()->sole()->type)->toBe('text');
});

test('quick create enforces the owning tenant', function (): void {
    $creator = makeTenantUserWithPermissions(['forms.create.padalinys'], $this->tenant);

    asUser($creator)->postJson(route('api.v1.admin.forms.store'), [
        'name' => ['lt' => 'Svetima apklausa'],
        'path' => [],
        'tenant_id' => $this->otherTenant->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('tenant_id');
});

test('quick create rejects users without create permission', function (array $permissions): void {
    $actor = $permissions === [] ? $this->plainUser : makeTenantUserWithPermissions($permissions, $this->tenant);

    asUser($actor)->postJson(route('api.v1.admin.forms.store'), [
        'name' => ['lt' => 'Apklausa'],
        'path' => [],
        'tenant_id' => $this->tenant->id,
    ])->assertForbidden();
})->with([
    'read only' => [['forms.read.padalinys']],
    'no form permissions' => [[]],
]);

test('quick create validates both closed-message translations', function (): void {
    $creator = makeTenantUserWithPermissions(['forms.create.padalinys'], $this->tenant);

    asUser($creator)->postJson(route('api.v1.admin.forms.store'), [
        'name' => ['lt' => 'Apklausa'],
        'path' => [],
        'tenant_id' => $this->tenant->id,
        'closed_message' => ['lt' => str_repeat('ž', 1001), 'en' => str_repeat('a', 1001)],
    ])->assertUnprocessable()->assertJsonValidationErrors(['closed_message.lt', 'closed_message.en']);
});
