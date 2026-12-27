<?php

use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Services\Reservations\ReservationPresenter;
use App\Settings\DutyTypeSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeAdminUser($this->tenant);
});

dataset('offered records', [
    'study programme' => [fn () => StudyProgram::factory()->create(), 'studyPrograms'],
    'resource' => [fn () => Resource::factory()->create(), 'resources'],
    'duty type' => [fn () => DutyType::factory()->create(), 'dutyTypes'],
    'institution type' => [fn () => InstitutionType::factory()->create(), 'institutionTypes'],
]);

test('archiving locks the record until it is unarchived', function (StudyProgram|Resource|DutyType|InstitutionType $record, string $route): void {
    asUser($this->admin)->patch(route("{$route}.archive", $record))->assertSessionHasNoErrors();
    expect($record->fresh()->isArchived())->toBeTrue()
        ->and($this->admin->can('update', $record->fresh()))->toBeFalse();
    asUser($this->admin)->getJson(route('api.v1.admin.recordAbilities', ['type' => $route, 'ids' => [$record->id]]))
        ->assertJsonPath("data.{$record->id}.update", false)
        ->assertJsonPath("data.{$record->id}.unarchive", true);

    asUser($this->admin)->patch(route("{$route}.unarchive", $record))->assertSessionHasNoErrors();
    expect($record->fresh()->isArchived())->toBeFalse()
        ->and($this->admin->can('update', $record->fresh()))->toBeTrue();
})->with('offered records');

test('a user without update rights cannot archive', function (StudyProgram|Resource|DutyType|InstitutionType $record, string $route): void {
    asUser(makeUser($this->tenant))->patch(route("{$route}.archive", $record))->assertForbidden();
    expect($record->fresh()->isArchived())->toBeFalse();
})->with('offered records');

test('a resource with unfinished reservations cannot be archived', function (): void {
    $resource = Resource::factory()->for($this->tenant)->create();
    $reservation = Reservation::factory()->create();
    $reservation->resources()->attach($resource->id, [
        'quantity' => 1, 'start_time' => now()->addDay(), 'end_time' => now()->addDays(2), 'state' => 'reserved',
    ]);

    asUser($this->admin)->patch(route('resources.archive', $resource))
        ->assertSessionHasErrors(['archived_at' => __('archive.unfinished_reservations')]);

    $reservation->resources()->updateExistingPivot($resource->id, ['state' => 'returned']);
    asUser($this->admin)->patch(route('resources.archive', $resource))->assertSessionHasNoErrors();
    expect($resource->fresh()->isArchived())->toBeTrue()
        ->and(Resource::query()->reservable()->whereKey($resource->id)->exists())->toBeFalse();
});

test('an archived resource is not reservable when adding to a reservation', function (): void {
    $resource = Resource::factory()->for($this->tenant)->create(['is_reservable' => true, 'archived_at' => now()]);

    $rows = ReservationPresenter::availableResources(['start' => now(), 'end' => now()->addDay()], [], []);

    expect(collect($rows)->firstWhere('id', $resource->id)['is_reservable'])->toBeFalse();
});

test('a type playing a system part cannot be archived', function (): void {
    $dutyType = DutyType::factory()->create();
    $institutionType = InstitutionType::factory()->create();
    $settings = app(DutyTypeSettings::class);
    $settings->curator_type_id = $dutyType->id;
    $settings->board_institution_type_id = $institutionType->id;
    $settings->save();

    asUser($this->admin)->patch(route('dutyTypes.archive', $dutyType))->assertSessionHasErrors('archived_at');
    asUser($this->admin)->patch(route('institutionTypes.archive', $institutionType))->assertSessionHasErrors('archived_at');
});

test('a duty keeps an archived type it has, may drop it, but cannot take a new one', function (): void {
    $held = DutyType::factory()->create(['archived_at' => now()]);
    $other = DutyType::factory()->create(['archived_at' => now()]);
    $duty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
    $duty->types()->attach($held);
    $save = fn (array $types) => asUser($this->admin)->patch(route('duties.update', $duty), [
        'name' => ['lt' => 'Atstovas'], 'institution_id' => $duty->institution_id, 'contacts_grouping' => 'none', 'types' => $types,
    ]);

    $save([$held->id])->assertSessionHasNoErrors();
    $save([$held->id, $other->id])->assertSessionHasErrors('types.1');
    expect($duty->types()->pluck('duty_types.id')->all())->toBe([$held->id]);

    $save([])->assertSessionHasNoErrors();
    expect($duty->types()->count())->toBe(0);
});
