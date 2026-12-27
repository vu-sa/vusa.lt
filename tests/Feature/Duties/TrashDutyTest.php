<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $this->admin = makeAdminUser($tenant);
    $this->duty = Duty::factory()->for(Institution::factory()->for($tenant))->create();
});

test('a duty that has ever had a member cannot be trashed', function (array $dates): void {
    Dutiable::factory()->forDuty($this->duty)->create($dates);

    asUser($this->admin)->delete(route('duties.destroy', $this->duty))
        ->assertSessionHas('error', __('archive.has_history', ['history' => '1 '.trans_choice('entities.dutiable.model', 1)]));

    expect($this->duty->fresh()->trashed())->toBeFalse();
})->with([
    'open-ended' => fn () => ['start_date' => today()->subYear(), 'end_date' => null],
    'ended' => fn () => ['start_date' => today()->subYear(), 'end_date' => today()->subDay()],
    'upcoming' => fn () => ['start_date' => today()->addMonth(), 'end_date' => null],
]);

test('a duty nobody has held can be trashed', function (): void {
    asUser($this->admin)->delete(route('duties.destroy', $this->duty))->assertSessionHas('info');

    expect($this->duty->fresh()->trashed())->toBeTrue();
});

test('a duty whose only open term belongs to a deleted person can be archived', function (): void {
    Dutiable::factory()->forDuty($this->duty)->create(['start_date' => today()->subYear(), 'end_date' => null])->user->delete();

    asUser($this->admin)->patch(route('duties.archive', $this->duty))->assertSessionHasNoErrors();

    expect($this->duty->fresh()->isArchived())->toBeTrue();
});

test('an assignment that waited for the lock is refused once the duty is in the trash', function (): void {
    $stale = Duty::query()->findOrFail($this->duty->id);
    $this->duty->delete();

    expect(fn () => app(DutyAssignmentService::class)->startTerm($stale, User::factory()->create()->id, null))
        ->toThrow(ValidationException::class)
        ->and($this->duty->dutiables()->exists())->toBeFalse();
});
