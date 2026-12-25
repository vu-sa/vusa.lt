<?php

use App\Enums\ResponsibilityPurpose;
use App\Enums\SystemDutyType;
use App\Models\DutyType;
use App\Models\InstitutionType;
use App\Models\Role;
use App\Models\Tenant;
use App\Services\SystemDutyTypes;
use App\Settings\DutyTypeSettings;
use Database\Factories\RoleFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeUser($this->tenant);
    $this->admin->givePermissionTo('settings.update.*');
});

function purposesPayload(array $purposes = [], array $dutyTypes = []): array
{
    return [
        'purposes' => [
            ...array_fill_keys(array_map(fn (ResponsibilityPurpose $purpose) => $purpose->value, ResponsibilityPurpose::cases()), null),
            ...$purposes,
        ],
        'duty_types' => [
            ...array_fill_keys(array_map(fn (SystemDutyType $part) => $part->value, SystemDutyType::cases()), null),
            ...$dutyTypes,
        ],
        'board_institution_type_id' => null,
    ];
}

test('managing settings is the settings permission, not a role id', function (): void {
    $member = makeUser($this->tenant);

    asUser($member)->get(route('settings.purposes.edit'))->assertForbidden();

    $settingsManager = Role::factory()->create();
    $settingsManager->givePermissionTo('settings.update.*');
    $member->duties()->first()->assignRole($settingsManager);

    asUserWithInertia($member->fresh())->get(route('settings.purposes.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Settings/EditSystemPurposesSettings')
            ->has('purposes', count(ResponsibilityPurpose::cases()))
            ->has('dutyTypes', count(SystemDutyType::cases())));
});

test('a purpose moves to the chosen responsibility and leaves the old one', function (): void {
    $old = RoleFactory::forPurpose(ResponsibilityPurpose::MemberRegistration);
    $new = Role::factory()->create();

    asUser($this->admin)
        ->post(route('settings.purposes.update'), purposesPayload([
            'member_registration' => $new->id,
            'student_representation' => Role::forPurpose(ResponsibilityPurpose::StudentRepresentation)?->id,
        ]))
        ->assertSessionHasNoErrors();

    expect($new->fresh()->purpose)->toBe(ResponsibilityPurpose::MemberRegistration)
        ->and($old->fresh()->purpose)->toBeNull();
});

test('one responsibility cannot carry two purposes', function (): void {
    $role = Role::factory()->create();

    asUser($this->admin)
        ->post(route('settings.purposes.update'), purposesPayload(['member_registration' => $role->id, 'student_rep_coordination' => $role->id]))
        ->assertSessionHasErrors();
});

test('the chosen contacts type cannot be deleted', function (): void {
    $type = DutyType::factory()->create();

    asUser($this->admin)
        ->post(route('settings.purposes.update'), purposesPayload(
            ['student_representation' => Role::forPurpose(ResponsibilityPurpose::StudentRepresentation)?->id],
            ['coordinator' => $type->id],
        ))
        ->assertSessionHasNoErrors();

    expect(app(DutyTypeSettings::class)->coordinator_type_id)->toBe($type->id)
        ->and(app(SystemDutyTypes::class)->id(SystemDutyType::Coordinator))->toBe($type->id);

    asUser(makeAdminUser($this->tenant))->delete(route('dutyTypes.destroy', $type))->assertSessionHas('error');

    $this->assertNotSoftDeleted($type);
});

test('the chosen board institution type is saved and cannot be deleted', function (): void {
    $type = InstitutionType::factory()->create();

    asUser($this->admin)
        ->post(route('settings.purposes.update'), [...purposesPayload(), 'board_institution_type_id' => $type->id])
        ->assertSessionHasNoErrors();

    expect(app(DutyTypeSettings::class)->board_institution_type_id)->toBe($type->id);

    asUser(makeAdminUser($this->tenant))->delete(route('institutionTypes.destroy', $type))->assertSessionHas('error');

    $this->assertNotSoftDeleted($type);
});

test('a submitted legacy mentor setting is ignored', function (): void {
    $type = DutyType::factory()->create();

    asUser($this->admin)
        ->post(route('settings.purposes.update'), purposesPayload([], ['curator' => $type->id, 'mentor' => $type->id]))
        ->assertSessionHasNoErrors();

    expect(app(DutyTypeSettings::class)->curator_type_id)->toBe($type->id);
});

test('viewing settings is its own permission: the pages open without the save controls and nothing can be written', function (): void {
    $member = makeUser($this->tenant);
    $viewer = Role::factory()->create();
    $viewer->givePermissionTo('settings.read.*');
    $member->duties()->first()->assignRole($viewer);
    $member = $member->fresh();

    asUserWithInertia($member)->get(route('settings.index'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('canEdit', false));
    asUserWithInertia($member)->get(route('settings.meetings.edit'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('canEdit', false));
    asUserWithInertia($member)->get(route('settings.cadences.index'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('canEdit', false));

    asUser($member)->post(route('settings.meetings.update'), ['type_ids' => []])->assertForbidden();
    asUser($member)->post(route('settings.purposes.update'), purposesPayload())->assertForbidden();
    asUser($member)->post(route('settings.cadences.defaults'), ['default_start_month_day' => '07-01', 'default_end_month_day' => '06-30'])->assertForbidden();
});

test('whoever may update settings is told they can edit', function (): void {
    asUserWithInertia($this->admin)->get(route('settings.index'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('canEdit', true));
});

test('flushing system duty types refreshes descendant ids within the same request', function (): void {
    $root = DutyType::factory()->create();
    app(DutyTypeSettings::class)->fill([SystemDutyType::Coordinator->settingKey() => $root->id])->save();
    $service = app(SystemDutyTypes::class);
    $service->flush();
    expect($service->idsWithDescendants(SystemDutyType::Coordinator))->toBe([$root->id]);
    $child = DutyType::factory()->create(['parent_id' => $root->id]);

    $service->flush();

    expect($service->idsWithDescendants(SystemDutyType::Coordinator))->toBe([$root->id, $child->id]);
});
