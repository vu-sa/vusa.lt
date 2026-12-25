<?php

use App\Actions\UpdateDuty;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\CallQueuedClosure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Spatie\Activitylog\Models\Activity;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config(['queue.default' => 'sync']);
});

function updateDutyActionData(Duty $duty, array $overrides = []): array
{
    return array_replace([
        'name' => ['lt' => 'Atnaujintos pareigos', 'en' => 'Updated duty'],
        'institution_id' => $duty->institution_id,
        'places_to_occupy' => 2,
        'contacts_grouping' => 'none',
    ], $overrides);
}

test('duty update persists attributes institution and types, leaving responsibilities to the record', function (): void {
    $actor = makeAdminUser(Tenant::query()->first());
    $duty = Duty::factory()->create();
    $institution = Institution::factory()->create();
    $role = Role::factory()->create();
    $typeRole = Role::factory()->create();
    $type = DutyType::factory()->create();
    ResponsibilityGrant::factory()->forDutyType($type)->of($typeRole)->create();

    app(UpdateDuty::class)->execute($duty, updateDutyActionData($duty, [
        'institution_id' => $institution->id,
        'description' => ['lt' => '<p>Aprašymas</p>', 'en' => '<p>Description</p>'],
        'email' => 'duty@example.com',
        'contacts_grouping' => 'tenant',
        'roles' => [$role->id],
        'types' => [$type->id],
    ]), $actor);

    $updated = $duty->fresh();
    expect($updated->getTranslations('name'))->toBe(['lt' => 'Atnaujintos pareigos', 'en' => 'Updated duty'])
        ->and($updated->getTranslation('description', 'en'))->toBe('<p>Description</p>')
        ->and($updated->institution_id)->toBe($institution->id)
        ->and($updated->email)->toBe('duty@example.com')
        ->and($updated->places_to_occupy)->toBe(2)
        ->and($updated->contacts_grouping)->toBe('tenant')
        ->and($updated->roles()->pluck('roles.id')->all())->toBe([$typeRole->id])
        ->and($updated->types()->pluck('duty_types.id')->all())->toBe([$type->id]);
});

test('duty update leaves omitted or null member lists alone and removes an empty list', function (array $overrides, ?string $expectedEndDate): void {
    $this->travelTo('2026-10-03 12:00:00');
    $duty = Duty::factory()->create();
    $row = Dutiable::factory()->forDuty($duty)->active()->create(['start_date' => '2026-10-01']);

    app(UpdateDuty::class)->execute($duty, updateDutyActionData($duty, $overrides));

    expect($row->fresh()->end_date?->toDateString())->toBe($expectedEndDate);
})->with([
    'omitted' => [[], null],
    'null' => [['current_users' => null], null],
    'empty' => [['current_users' => []], '2026-10-02'],
]);

test('moving a member into a tenant quota keeps membership continuous in both logs', function (): void {
    $this->travelTo('2026-10-03 12:00:00');
    $duty = Duty::factory()->create();
    $tenant = Tenant::query()->firstOrFail();
    $target = Duty::factory()->create();
    $duty->exOfficioTargetDuties()->attach($target);
    $term = Dutiable::factory()->forDuty($duty)->active()->create(['start_date' => '2026-10-01']);
    $member = $term->user;
    $activityCount = Activity::forSubject($member)->forEvent('relation_updated')->count();

    app(UpdateDuty::class)->execute($duty, updateDutyActionData($duty, [
        'current_users' => [],
        'ex_officio_target_duty_ids' => [$target->id],
        'assignable_tenants' => [['tenant_id' => $tenant->id, 'quota' => 1, 'user_ids' => [$member->id]]],
    ]));

    expect($term->fresh()->end_date->toDateString())->toBe('2026-10-02')
        ->and($duty->dutiables()->notEnded()->sole()->tenant_id)->toBe($tenant->id)
        ->and($target->dutiables()->notEnded()->sole()->dutiable_id)->toBe($member->id)
        ->and(Activity::forSubject($duty)->forEvent('relation_updated')->exists())->toBeFalse()
        ->and(Activity::forSubject($target)->forEvent('relation_updated')->count())->toBe(1)
        ->and(Activity::forSubject($member)->forEvent('relation_updated')->count())->toBe($activityCount);
});

test('duty update clears omitted types targets and assignable tenants but keeps responsibilities', function (): void {
    $duty = Duty::factory()->create();
    $duty->assignRole(Role::factory()->create());
    $duty->types()->attach(DutyType::factory()->create());
    $duty->exOfficioTargetDuties()->attach(Duty::factory()->create());
    $duty->assignableTenants()->attach(Tenant::factory()->create());

    app(UpdateDuty::class)->execute($duty, updateDutyActionData($duty));

    expect($duty->roles()->count())->toBe(1)
        ->and($duty->types()->count())->toBe(0)
        ->and($duty->exOfficioTargetDuties()->count())->toBe(0)
        ->and($duty->assignableTenants()->count())->toBe(0);
});

test('the duty form cannot grant responsibilities, not even super admin', function (): void {
    $duty = Duty::factory()->create();
    $superRole = Role::findByName(config('permission.super_admin_role_name'));

    app(UpdateDuty::class)->execute($duty, updateDutyActionData($duty, ['roles' => [$superRole->id]]));

    expect($duty->roles()->count())->toBe(0)
        ->and($duty->responsibilityGrants()->count())->toBe(0);
});

test('assignable tenant removal ends only root seats while retained tenants sync manual representatives', function (): void {
    $this->travelTo('2026-10-03 12:00:00');
    $duty = Duty::factory()->create();
    $removedTenant = Tenant::factory()->create();
    $retainedTenant = Tenant::factory()->create();
    $duty->assignableTenants()->attach([$removedTenant->id, $retainedTenant->id]);
    $source = Dutiable::factory()->active()->create(['start_date' => '2026-10-01']);
    $removed = Dutiable::factory()->forDuty($duty)->forTenant($removedTenant)->active()->create(['start_date' => '2026-10-01', 'end_date' => '2026-11-01']);
    $removedDerived = Dutiable::factory()->forDuty($duty)->forTenant($removedTenant)->active()->create(['start_date' => '2026-10-01', 'via_dutiable_id' => $source->id]);
    $retainedDerived = Dutiable::factory()->forDuty($duty)->forTenant($retainedTenant)->active()->create(['start_date' => '2026-10-01', 'via_dutiable_id' => $source->id]);
    $retained = Dutiable::factory()->forDuty($duty)->forTenant($retainedTenant)->active()->create(['start_date' => '2026-10-01']);
    $owning = Dutiable::factory()->forDuty($duty)->active()->create(['start_date' => '2026-10-01']);

    app(UpdateDuty::class)->execute($duty, updateDutyActionData($duty, [
        'assignable_tenants' => [['tenant_id' => $retainedTenant->id, 'quota' => 3, 'user_ids' => [$retained->dutiable_id]]],
    ]));

    expect($removed->fresh()->end_date->toDateString())->toBe('2026-10-02')
        ->and($removedDerived->fresh()->end_date)->toBeNull()
        ->and($retainedDerived->fresh()->end_date)->toBeNull()
        ->and($retained->fresh()->end_date)->toBeNull()
        ->and($owning->fresh()->end_date)->toBeNull()
        ->and($duty->assignableTenants()->first()->pivot->quota)->toBe(3);
});

test('target seats are reconciled inside the outer transaction', function (): void {
    $duty = Duty::factory()->create();
    $target = Duty::factory()->create();
    $source = Dutiable::factory()->forDuty($duty)->active()->create();

    DB::beginTransaction();
    try {
        app(UpdateDuty::class)->execute($duty, updateDutyActionData($duty, ['ex_officio_target_duty_ids' => [$target->id]]));
        expect(Dutiable::where('via_dutiable_id', $source->id)->count())->toBe(1);
        DB::commit();
    } catch (Throwable $exception) {
        DB::rollBack();
        throw $exception;
    }

    $derived = Dutiable::where('via_dutiable_id', $source->id)->firstOrFail();
    expect($derived->duty_id)->toBe($target->id)
        ->and($derived->dutiable_id)->toBe($source->dutiable_id);
});

test('saving a stale duty edit preserves a foreign representative added after validation', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $foreignTenant = Tenant::query()->whereKeyNot($tenant->id)->firstOrFail();
    $actor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);
    $duty = Duty::factory()->for(Institution::factory()->for($tenant))->create();
    $duty->assignableTenants()->attach($foreignTenant, ['quota' => 2]);
    $data = updateDutyActionData($duty, [
        'assignable_tenants' => [['tenant_id' => $foreignTenant->id, 'quota' => 2, 'user_ids' => []]],
    ]);
    $rep = Dutiable::factory()->forDuty($duty)->forTenant($foreignTenant)->active()->create();

    app(UpdateDuty::class)->execute($duty, $data, $actor);

    expect($rep->fresh()->end_date)->toBeNull();
});

test('target unlink clips seats inside the transaction and keeps derived membership history', function (): void {
    $this->travelTo('2026-10-03 12:00:00');
    $duty = Duty::factory()->create();
    $target = Duty::factory()->create();
    $duty->exOfficioTargetDuties()->attach($target);
    $source = Dutiable::factory()->forDuty($duty)->active()->create(['start_date' => '2026-10-01']);
    $derived = Dutiable::where('via_dutiable_id', $source->id)->firstOrFail();

    DB::beginTransaction();
    try {
        app(UpdateDuty::class)->execute($duty, updateDutyActionData($duty));
        expect($derived->fresh()->end_date->toDateString())->toBe('2026-10-02');
        DB::commit();
    } catch (Throwable $exception) {
        DB::rollBack();
        throw $exception;
    }

    expect($derived->fresh()->end_date->toDateString())->toBe('2026-10-02');
});

test('outer rollback discards duty changes links and reconciled target seats', function (): void {
    $duty = Duty::factory()->create();
    $originalName = $duty->getTranslations('name');
    $target = Duty::factory()->create();
    $source = Dutiable::factory()->forDuty($duty)->active()->create();

    DB::beginTransaction();
    try {
        app(UpdateDuty::class)->execute($duty, updateDutyActionData($duty, ['ex_officio_target_duty_ids' => [$target->id]]));
    } finally {
        DB::rollBack();
    }
    DB::transaction(fn () => null);

    expect($duty->fresh()->getTranslations('name'))->toBe($originalName)
        ->and($duty->exOfficioTargetDuties()->count())->toBe(0)
        ->and(Dutiable::where('via_dutiable_id', $source->id)->count())->toBe(0);
});

test('ex officio reconciliation never queues seat work', function (): void {
    $duty = Duty::factory()->create();
    $target = Duty::factory()->create();
    $duty->exOfficioTargetDuties()->attach($target);
    Queue::fake([CallQueuedClosure::class]);

    app(UpdateDuty::class)->execute($duty, updateDutyActionData($duty, ['ex_officio_target_duty_ids' => [$target->id]]));

    Queue::assertNotPushed(CallQueuedClosure::class);
    expect($duty->exOfficioTargetDuties()->pluck('duties.id')->all())->toBe([$target->id]);
});
