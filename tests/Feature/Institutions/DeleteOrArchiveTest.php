<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\StudyProgram;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeAdminUser($this->tenant);
});

dataset('records with history', [
    'institution with a meeting' => [function () {
        $institution = Institution::factory()->create();
        Meeting::factory()->create()->institutions()->attach($institution);

        return $institution;
    }, 'institutions', 'entities.meeting.model'],
    'institution with a term' => [function () {
        $duty = Duty::factory()->for(Institution::factory())->create();
        Dutiable::factory()->forDuty($duty)->create(['start_date' => today()->subYear(), 'end_date' => today()->subDay()]);

        return $duty->institution;
    }, 'institutions', 'entities.dutiable.model'],
    'resource with a reservation' => [function () {
        $resource = Resource::factory()->create();
        Reservation::factory()->create()->resources()->attach($resource->id, [
            'quantity' => 1, 'start_time' => now()->subDays(2), 'end_time' => now()->subDay(), 'state' => 'returned',
        ]);

        return $resource;
    }, 'resources', 'entities.reservation.model'],
    'programme with a term' => [function () {
        $programme = StudyProgram::factory()->create();
        Dutiable::factory()->withStudyProgram($programme)->create();

        return $programme;
    }, 'studyPrograms', 'entities.dutiable.model'],
]);

test('a record with history stays out of the trash and says what it holds', function (Institution|Resource|StudyProgram $record, string $collection, string $noun): void {
    $history = '1 '.trans_choice($noun, 1);

    asUser($this->admin)->getJson(route('api.v1.admin.trash.history', ['collection' => $collection, 'id' => $record->id]))
        ->assertOk()->assertJsonPath('data', ['history' => $history, 'can_archive' => true, 'duties_count' => $record instanceof Institution ? $record->duties()->count() : 0]);
    asUser($this->admin)->delete(route("{$collection}.destroy", $record))
        ->assertSessionHas('error', __('archive.has_history', ['history' => $history]));

    $this->assertNotSoftDeleted($record);
})->with('records with history');

test('a record without history can be deleted', function (): void {
    $resource = Resource::factory()->create();

    asUser($this->admin)->getJson(route('api.v1.admin.trash.history', ['collection' => 'resources', 'id' => $resource->id]))
        ->assertJsonPath('data.history', null);
    asUser($this->admin)->delete(route('resources.destroy', $resource))->assertSessionHas('info');

    $this->assertSoftDeleted($resource);
});

test('only those who may delete a record can ask about its history', function (): void {
    $resource = Resource::factory()->for($this->tenant)->create();

    asUser(makeUser($this->tenant))
        ->getJson(route('api.v1.admin.trash.history', ['collection' => 'resources', 'id' => $resource->id]))
        ->assertForbidden();
});

test('records in the trash move to the archive, and a blocked one stays in the trash', function (): void {
    [$free, $reserved] = Resource::factory()->count(2)->create();
    Reservation::factory()->create()->resources()->attach($reserved->id, [
        'quantity' => 1, 'start_time' => now()->addDay(), 'end_time' => now()->addDays(2), 'state' => 'reserved',
    ]);
    $free->delete();
    $reserved->delete();

    asUser($this->admin)->getJson(route('api.v1.admin.trash.abilities', ['collection' => 'resources', 'ids' => [$free->id]]))
        ->assertJsonPath("data.{$free->id}.archive", true);
    asUser($this->admin)->post(route('trash.bulkArchive', 'resources'), ['ids' => [$free->id, $reserved->id]])
        ->assertSessionHas('warning', __('trash.bulk_archived', ['count' => 1]).' '
            .__('trash.bulk_skipped', ['count' => 1, 'reason' => __('archive.unfinished_reservations')]));

    expect($free->fresh()->trashed())->toBeFalse()
        ->and($free->fresh()->isArchived())->toBeTrue()
        ->and($reserved->fresh()->trashed())->toBeTrue()
        ->and($reserved->fresh()->isArchived())->toBeFalse();
});

test('moving to the archive needs rights to the record', function (): void {
    $resource = Resource::factory()->for($this->tenant)->create();
    $resource->delete();

    asUser(makeUser($this->tenant))->post(route('trash.bulkArchive', 'resources'), ['ids' => [$resource->id]])->assertForbidden();

    expect($resource->fresh()->trashed())->toBeTrue();
});
