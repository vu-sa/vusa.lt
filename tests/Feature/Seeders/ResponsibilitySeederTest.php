<?php

use App\Models\DutyType;
use App\Models\Problem;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Permissions\PermissionCatalog;
use Database\Seeders\ResponsibilitySeeder;
use Database\Seeders\TypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

/**
 * A user whose duty was tagged with the type before the responsibility was granted to it.
 */
function userWithDutyTypedBeforeGrant(int $typeId, string $roleName): User
{
    $type = DutyType::query()->findOrFail($typeId);
    $type->roles()->detach(Role::findByName($roleName)->id);

    $user = makeUser(Tenant::query()->firstOrFail());
    $user->duties()->first()->types()->attach($type);

    return $user;
}

test('a duty of a granting type holds the responsibility, even when it existed before the grant', function (int $typeId, string $name): void {
    $duty = userWithDutyTypedBeforeGrant($typeId, $name)->duties()->first();

    $this->seed(ResponsibilitySeeder::class);

    expect($duty->fresh()->hasRole($name))->toBeTrue();
})->with(fn (): array => collect(ResponsibilitySeeder::responsibilities())
    ->filter(fn (array $definition): bool => isset($definition['granted_to_type']))
    ->map(fn (array $definition, string $name): array => [$definition['granted_to_type'], $name])
    ->all());

test('every coordinator can register problems', function (): void {
    $coordinator = userWithDutyTypedBeforeGrant(TypeSeeder::COORDINATOR_DUTY_TYPE_ID, ResponsibilitySeeder::PROBLEMS);

    $this->seed(ResponsibilitySeeder::class);

    expect($coordinator->fresh()->can('create', Problem::class))->toBeTrue();
});

test('every listed permission can be granted', function (string $name): void {
    expect(array_diff(ResponsibilitySeeder::permissions($name), PermissionCatalog::names()))->toBeEmpty();
})->with(fn (): array => array_keys(ResponsibilitySeeder::responsibilities()));

test('seeding again changes nothing', function (): void {
    $state = fn (): array => [
        Role::query()->count(),
        ResponsibilityGrant::query()->count(),
        DB::table('role_has_permissions')->count(),
        DB::table('role_can_attach_duty_types')->count(),
    ];
    $before = $state();

    $this->seed(ResponsibilitySeeder::class);

    expect($state())->toBe($before);
});
