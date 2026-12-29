<?php

use App\Actions\GetRecentlyEditedRecords;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\ResponsibilityGrant;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->first();
    $this->coordinator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $this->member = makeUser($this->tenant);
});

/**
 * A seat in a tenant's institution, with an optional holder ending on the given date.
 */
function seatIn(Tenant $tenant, ?string $endsOn = null): Duty
{
    $duty = Duty::factory()->for(Institution::factory()->for($tenant), 'institution')->create();

    if ($endsOn !== null) {
        $duty->users()->attach(makeUser($tenant)->id, ['start_date' => now()->subYear()->toDateString(), 'end_date' => $endsOn]);
    }

    return $duty;
}

describe('access', function (): void {
    test('a member with no organisation sections is refused', function (): void {
        asUser($this->member)->get(route('dashboard.organizacija'))->assertStatus(403);
    });

    test('a coordinator opens it', function (): void {
        asUserWithInertia($this->coordinator)->get(route('dashboard.organizacija'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/ShowOrganizacija')
                ->where('canSeeDuties', true)
                ->has('counts.emptyDuties')
                ->missing('counts.duties')
                ->missing('counts.members')
                ->missing('counts.endingSoon')
                ->has('endingTerms')
                ->has('coordinatorGaps')
                ->missing('recentlyEdited')
            );
    });

    test('coordinator gaps include only authorized padaliniai without a current coordinator', function (): void {
        $duty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
        $holder = makeUser($this->tenant);
        $holder->duties()->attach($duty, ['start_date' => now()->subMonth()->toDateString()]);
        ResponsibilityGrant::factory()->forDuty($duty)->forTenant($this->tenant)->create();

        asUserWithInertia($this->coordinator)->get(route('dashboard.organizacija'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('coordinatorGaps', fn ($gaps) => collect($gaps)->pluck('id')
                    ->doesntContain($this->tenant->id)
                    && collect($gaps)->pluck('id')->doesntContain($this->otherTenant->id)));

        $duty->current_users()->detach($holder);

        asUserWithInertia($this->coordinator)->get(route('dashboard.organizacija'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('coordinatorGaps', fn ($gaps) => collect($gaps)->pluck('id')->contains($this->tenant->id)));
    });

    test('guests are redirected', function (): void {
        $this->get(route('dashboard.organizacija'))->assertRedirect();
    });
});

describe('what it counts', function (): void {
    test('empty seats are counted only in tenants the user may read', function (): void {
        $empty = asUser($this->coordinator)->get(route('dashboard.organizacija'))->viewData('page')['props']['counts']['emptyDuties'];

        seatIn($this->tenant);
        seatIn($this->otherTenant);

        asUserWithInertia($this->coordinator)->get(route('dashboard.organizacija'))
            ->assertInertia(fn (Assert $page) => $page->where('counts.emptyDuties', $empty + 1));
    });

    test('terms ending within thirty days are listed soonest first, later ones are not', function (): void {
        $soon = seatIn($this->tenant, now()->addDays(5)->toDateString());
        seatIn($this->tenant, now()->addDays(20)->toDateString());
        seatIn($this->tenant, now()->addDays(90)->toDateString());
        seatIn($this->otherTenant, now()->addDays(3)->toDateString());

        asUserWithInertia($this->coordinator)->get(route('dashboard.organizacija'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('endingTerms', 2)
                ->where('endingTerms.0.duty_id', (string) $soon->id)
            );
    });

    test('the recently edited list is deferred', function (): void {
        asUserWithInertia($this->coordinator)->get(route('dashboard.organizacija'))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $deferred) => $deferred->has('recentlyEdited'))
            );
    });

    test('recently edited lists only records the user changed and can still view, newest first', function (): void {
        $institution = $this->coordinator->duties()->first()->institution;
        $mine = Meeting::factory()->hasAttached($institution)->create(['title' => 'Mano posėdis']);
        $older = Meeting::factory()->hasAttached($institution)->create(['title' => 'Senesnis posėdis']);
        $notMine = Meeting::factory()->hasAttached($institution)->create(['title' => 'Svetimas posėdis']);
        $noAccess = Meeting::factory()->create(['title' => 'Nematomas posėdis']);

        activity()->performedOn($older)->causedBy($this->coordinator)->log('updated');
        activity()->performedOn($noAccess)->causedBy($this->coordinator)->log('updated');
        activity()->performedOn($notMine)->causedBy(makeUser($this->tenant))->log('updated');
        $this->travel(1)->minute();
        activity()->performedOn($mine)->causedBy($this->coordinator)->log('updated');

        $records = GetRecentlyEditedRecords::execute($this->coordinator);

        expect($records->pluck('title')->all())->toBe(['Mano posėdis', 'Senesnis posėdis'])
            ->and($records->first()['href'])->toBe(route('meetings.show', $mine));
    });

    test('recently edited keeps distinct records when one record has many edits', function (): void {
        $institution = $this->coordinator->duties()->first()->institution;
        $meeting = Meeting::factory()->hasAttached($institution)->create(['title' => 'Vienas posėdis']);

        $older = Meeting::factory()->hasAttached($institution)->create(['title' => 'Senesnis posėdis']);
        activity()->performedOn($older)->causedBy($this->coordinator)->log('updated');
        $this->travel(1)->minute();

        foreach (range(1, 46) as $ignored) {
            activity()->performedOn($meeting)->causedBy($this->coordinator)->log('updated');
        }

        expect(GetRecentlyEditedRecords::execute($this->coordinator)->pluck('title')->all())->toBe(['Vienas posėdis', 'Senesnis posėdis']);
    });
});
