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

test('a duty with a current or upcoming member cannot be trashed', function (array $dates): void {
    Dutiable::factory()->forDuty($this->duty)->create($dates);

    asUser($this->admin)->delete(route('duties.destroy', $this->duty))
        ->assertSessionHas('error', __('trash.blocked.duty_has_members'));

    expect($this->duty->fresh()->trashed())->toBeFalse();
})->with([
    'open-ended' => fn () => ['start_date' => today()->subYear(), 'end_date' => null],
    'last day today' => fn () => ['start_date' => today()->subYear(), 'end_date' => today()],
    'upcoming' => fn () => ['start_date' => today()->addMonth(), 'end_date' => null],
]);

test('a duty with only past or deleted members can be trashed', function (): void {
    Dutiable::factory()->forDuty($this->duty)->create(['start_date' => today()->subYear(), 'end_date' => today()->subDay()]);
    Dutiable::factory()->forDuty($this->duty)->create(['start_date' => today()->subYear(), 'end_date' => null])->user->delete();

    asUser($this->admin)->delete(route('duties.destroy', $this->duty))->assertSessionHas('info');

    expect($this->duty->fresh()->trashed())->toBeTrue();
});

test('an assignment that waited for the lock is refused once the duty is in the trash', function (): void {
    $stale = Duty::query()->findOrFail($this->duty->id);
    $this->duty->delete();

    expect(fn () => app(DutyAssignmentService::class)->startTerm($stale, User::factory()->create()->id, null))
        ->toThrow(ValidationException::class)
        ->and($this->duty->dutiables()->exists())->toBeFalse();
});
