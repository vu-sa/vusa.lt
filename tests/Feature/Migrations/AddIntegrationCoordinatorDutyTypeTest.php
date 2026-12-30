<?php

use App\Enums\SystemDutyType;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Role;
use App\Services\SystemDutyTypes;
use App\Settings\DutyTypeSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

pest()->use(RefreshDatabase::class);

function integrationCoordinatorMigration(): SettingsMigration
{
    return require database_path('settings/2026_12_29_100000_add_integration_coordinator_duty_type.php');
}

test('the new type joins the duties named for it and keeps their coordinator type', function (): void {
    $coordinator = DutyType::factory()->create();
    app(DutyTypeSettings::class)->fill(['coordinator_type_id' => $coordinator->id])->save();
    $role = Role::factory()->create();
    DB::table('role_can_attach_duty_types')->insert(['role_id' => $role->id, 'duty_type_id' => $coordinator->id]);

    $duty = function (string $name, ?DutyType $type): Duty {
        $duty = Duty::factory()->create(['name' => ['lt' => $name]]);
        $duty->types()->sync($type === null ? [] : [$type->id]);

        return $duty;
    };
    $named = $duty('Integracijos proceso koordinatorė', $coordinator);
    $other = $duty('Finansų koordinatorius', $coordinator);
    $untyped = $duty('Integracijos proceso koordinatorius', null);

    integrationCoordinatorMigration()->down();
    integrationCoordinatorMigration()->up();

    $typeId = DB::table('settings')->where(['group' => 'duty_types', 'name' => 'integration_coordinator_type_id'])->value('payload');
    $type = DutyType::query()->findOrFail((int) $typeId);

    expect($type->parent_id)->toBe($coordinator->id)
        ->and($named->types()->pluck('duty_types.id')->sort()->values()->all())->toBe([$coordinator->id, $type->id])
        ->and($other->types()->pluck('duty_types.id')->all())->toBe([$coordinator->id])
        ->and($untyped->types()->count())->toBe(0)
        ->and(DB::table('role_can_attach_duty_types')->where('duty_type_id', $type->id)->pluck('role_id')->all())->toBe([$role->id]);
});

test('nothing is created without a coordinator type', function (): void {
    app(DutyTypeSettings::class)->fill(['coordinator_type_id' => null])->save();
    $count = DutyType::query()->count();

    integrationCoordinatorMigration()->down();
    integrationCoordinatorMigration()->up();

    expect(DutyType::query()->count())->toBe($count)
        ->and(app(SystemDutyTypes::class)->id(SystemDutyType::IntegrationCoordinator))->toBeNull();
});
