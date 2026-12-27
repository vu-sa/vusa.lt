<?php

use App\Enums\InstitutionScope;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\News;
use App\Models\Page;
use App\Models\Resource;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('guests cannot query record abilities', function (): void {
    $this->getJson(route('api.v1.admin.recordAbilities', ['type' => 'resources', 'ids' => ['missing']]))
        ->assertUnauthorized();
});

test('invalid ability batches return 422', function (array $query): void {
    asUser(User::factory()->create())
        ->getJson(route('api.v1.admin.recordAbilities', $query))
        ->assertUnprocessable();
})->with([
    'unknown type' => [['type' => User::class, 'ids' => ['missing']]],
    'too many ids' => [['type' => 'resources', 'ids' => range(1, 101)]],
    'nested id' => [['type' => 'resources', 'ids' => [['unexpected' => 'id']]]],
    'missing ids' => [['type' => 'resources']],
]);

test('a tenant resource editor only receives mutation abilities within their tenant', function (): void {
    [$tenant, $otherTenant] = Tenant::query()->take(2)->get();
    $editor = makeTenantUserWithRole(ResponsibilitySeeder::RESERVATIONS, $tenant);
    $own = Resource::factory()->for($tenant)->create();
    $other = Resource::factory()->for($otherTenant)->create();

    asUser($editor)->getJson(route('api.v1.admin.recordAbilities', [
        'type' => 'resources', 'ids' => [$own->id, $other->id, 'missing'],
    ]))->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath("data.{$own->id}", ['update' => true, 'delete' => true, 'unarchive' => false])
        ->assertJsonPath("data.{$other->id}", ['update' => false, 'delete' => false, 'unarchive' => false])
        ->assertJsonMissingPath('data.missing');
});

test('a read-only member receives no resource mutation abilities', function (): void {
    $tenant = Tenant::query()->first();
    $resource = Resource::factory()->for($tenant)->create();

    asUser(makeUser($tenant))->getJson(route('api.v1.admin.recordAbilities', [
        'type' => 'resources', 'ids' => [$resource->id],
    ]))->assertOk()->assertJsonPath("data.{$resource->id}", ['update' => false, 'delete' => false, 'unarchive' => false]);
});

test('unreadable institutions are omitted from the response', function (): void {
    $institution = Institution::factory()->archived()->create();

    asUser(User::factory()->create())->getJson(route('api.v1.admin.recordAbilities', [
        'type' => 'institutions', 'ids' => [$institution->id, 'missing'],
    ]))->assertOk()->assertExactJson(['success' => true, 'data' => []]);
});

test('trashed records are omitted from live abilities', function (): void {
    $tenant = Tenant::query()->first();
    $resource = Resource::factory()->for($tenant)->create();
    $resource->delete();

    asUser(makeTenantUserWithRole(ResponsibilitySeeder::RESERVATIONS, $tenant))
        ->getJson(route('api.v1.admin.recordAbilities', ['type' => 'resources', 'ids' => [$resource->id]]))
        ->assertOk()->assertJsonMissingPath("data.{$resource->id}");
});

test('news and pages record abilities follow policy delete/update permissions rather than create', function (string $type, string $modelClass): void {
    [$tenant, $otherTenant] = Tenant::query()->take(2)->get();
    $own = $modelClass::factory()->for($tenant)->create();
    $other = $modelClass::factory()->for($otherTenant)->create();

    $creatorOnly = makeUser($tenant);
    $creatorOnly->givePermissionTo(["{$type}.read.padalinys", "{$type}.create.padalinys"]);

    asUser($creatorOnly)->getJson(route('api.v1.admin.recordAbilities', [
        'type' => $type,
        'ids' => [$own->id, $other->id],
    ]))->assertOk()
        ->assertJsonPath("data.{$own->id}", ['update' => false, 'delete' => false])
        ->assertJsonMissingPath("data.{$other->id}");

    $deleter = makeUser($tenant);
    $deleter->givePermissionTo(["{$type}.read.padalinys", "{$type}.delete.padalinys"]);

    asUser($deleter)->getJson(route('api.v1.admin.recordAbilities', [
        'type' => $type,
        'ids' => [$own->id],
    ]))->assertOk()
        ->assertJsonPath("data.{$own->id}", ['update' => false, 'delete' => true]);
})->with([
    'news' => ['news', News::class],
    'pages' => ['pages', Page::class],
]);

test('institution rows expose activity recording only to eligible readers', function (bool $mayRecord): void {
    $tenant = Tenant::query()->first();
    $institution = Institution::factory()->for($tenant)
        ->hasAttached(InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa), [], 'types')
        ->create();
    $reader = makeUser($tenant);
    $reader->givePermissionTo('institutions.read.padalinys');
    if ($mayRecord) {
        $reader->givePermissionTo('meetings.create.padalinys');
    }

    asUser($reader)->getJson(route('api.v1.admin.recordAbilities', [
        'type' => 'institutions', 'ids' => [$institution->id],
    ]))->assertOk()
        ->assertJsonPath("data.{$institution->id}.recordMeeting", $mayRecord)
        ->assertJsonPath("data.{$institution->id}.reportActivity", false)
        ->assertJsonPath("data.{$institution->id}.isInternal", true);
})->with([true, false]);

test('an editor without read permission still receives their abilities', function (): void {
    $tenant = Tenant::query()->first();
    $news = News::factory()->for($tenant)->create();
    $editor = makeUser($tenant);
    $editor->givePermissionTo('news.update.padalinys');

    asUser($editor)->getJson(route('api.v1.admin.recordAbilities', [
        'type' => 'news', 'ids' => [$news->id],
    ]))->assertOk()
        ->assertJsonPath("data.{$news->id}", ['update' => true, 'delete' => false]);
});
