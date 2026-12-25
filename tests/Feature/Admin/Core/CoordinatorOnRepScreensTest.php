<?php

use App\Actions\GetInstitutionCoordinators;
use App\Actions\GetUserCoordinators;
use App\Enums\InstitutionScope;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\ResponsibilityGrant;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\Services\ResponsibilityResolver;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->institution = Institution::factory()->for($this->tenant)->create();

    $this->managerDuty = Duty::factory()->for($this->institution)->create([
        'name' => ['lt' => 'Koordinatorius', 'en' => 'Coordinator'],
        'email' => 'koordinatorius@vusa.lt',
    ]);
    ResponsibilityGrant::factory()->forDuty($this->managerDuty)->forTenant($this->tenant)->create();
    $this->coordinator = User::factory()->create(['name' => 'Ona Koordinatorė', 'email' => 'ona@gmail.com']);
    $this->coordinator->duties()->attach($this->managerDuty, ['start_date' => now()->subMonth(), 'end_date' => null]);
});

/** The card a rep sees for one institution, or null. */
function coordinatorCardFor(Institution $institution, ?User $except = null): ?array
{
    return GetInstitutionCoordinators::execute([$institution], $except)[0] ?? null;
}

describe('GetInstitutionCoordinators', function (): void {
    test('names the koordinatorius with their duty', function (): void {
        expect(coordinatorCardFor($this->institution))
            ->toMatchArray(['name' => 'Ona Koordinatorė', 'duty' => 'Koordinatorius']);
    });

    test('is written to at the coordinator duty, not a personal or unrelated duty address', function (): void {
        $this->coordinator->duties()->attach(
            Duty::factory()->for($this->institution)->create(['name' => ['lt' => 'Narys', 'en' => 'Member'], 'email' => 'narys@vusa.lt']),
            ['start_date' => now()->subYear(), 'end_date' => null],
        );

        expect(coordinatorCardFor($this->institution))
            ->toMatchArray(['email' => 'koordinatorius@vusa.lt', 'duty' => 'Koordinatorius']);
    });

    test('falls back to their vusa.lt address when the coordinator duty has none', function (): void {
        $this->managerDuty->update(['email' => null]);
        $this->coordinator->duties()->attach(
            Duty::factory()->for($this->institution)->create(['email' => 'ona@vusa.lt']),
            ['start_date' => now()->subYear(), 'end_date' => null],
        );

        expect(coordinatorCardFor($this->institution)['email'])->toBe('ona@vusa.lt');
    });

    test('is never the person asking', function (): void {
        expect(coordinatorCardFor($this->institution, $this->coordinator))->toBeNull();
    });

    test('is null for a body that is not a VU body', function (InstitutionScope $scope): void {
        $this->institution->types()->attach(InstitutionType::factory()->withGovernanceScope($scope)->create());

        expect(coordinatorCardFor($this->institution->fresh()))->toBeNull();
    })->with(['VU SA body' => InstitutionScope::Vusa, 'national body' => InstitutionScope::National, 'international body' => InstitutionScope::International]);

    test('names whoever coordinates the institution\'s type instead of the padalinys coordinator', function (): void {
        $senate = InstitutionType::factory()->withGovernanceScope()->create();
        $this->institution->types()->attach($senate);
        $centralDuty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create(['name' => ['lt' => 'CB koordinatorius', 'en' => 'CB coordinator']]);
        ResponsibilityGrant::factory()->forDuty($centralDuty)->forType($senate)->create();
        User::factory()->create(['name' => 'Jonas Centras'])->duties()->attach($centralDuty, ['start_date' => now()->subMonth()]);

        expect(coordinatorCardFor($this->institution->fresh()))->toMatchArray(['name' => 'Jonas Centras', 'duty' => 'CB koordinatorius']);
    });

    test('is null when the tenant has no coordinator', function (): void {
        expect(coordinatorCardFor(Institution::factory()->for(Tenant::factory()->create())->create()))->toBeNull();
    });
});

describe('GetUserCoordinators', function (): void {
    beforeEach(function (): void {
        $this->rep = User::factory()->create();
        $this->seatIn = function (Institution $institution): void {
            $this->rep->duties()->attach(Duty::factory()->for($institution)->create(), ['start_date' => now()->subMonth(), 'end_date' => null]);
        };
    });

    test('names one coordinator per tenant the rep sits in', function (): void {
        $otherTenant = Tenant::factory()->create();
        $otherInstitution = Institution::factory()->for($otherTenant)->create();
        $otherDuty = Duty::factory()->for($otherInstitution)->create();
        ResponsibilityGrant::factory()->forDuty($otherDuty)->forTenant($otherTenant)->create();
        User::factory()->create(['name' => 'Petras Koordinatorius'])
            ->duties()->attach($otherDuty, ['start_date' => now()->subMonth(), 'end_date' => null]);

        ($this->seatIn)($this->institution);
        ($this->seatIn)($otherInstitution);

        expect(collect(GetUserCoordinators::execute($this->rep->fresh()))->pluck('name')->sort()->values()->all())
            ->toBe(['Ona Koordinatorė', 'Petras Koordinatorius']);
    });

    test('lists a shared coordinator once, with every institution they cover', function (): void {
        $secondInstitution = Institution::factory()->for($this->tenant)->create();

        ($this->seatIn)($this->institution);
        ($this->seatIn)($secondInstitution);

        $coordinators = GetUserCoordinators::execute($this->rep->fresh());

        expect($coordinators)->toHaveCount(1)
            ->and($coordinators[0]['institutions'])->toHaveCount(2);
    });

    test('names the institutions even after the authorizer has cached the duties', function (): void {
        ($this->seatIn)($this->institution);
        $rep = $this->rep->fresh();

        app(ModelAuthorizer::class)->allows($rep, 'meetings.read.padalinys');

        expect(GetUserCoordinators::execute($rep)[0]['institutions'])->toBe([$this->institution->name]);
    });

    test('leaves a VU SA body out of what the coordinator covers', function (): void {
        $vusaType = InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create();
        $board = Institution::factory()->for($this->tenant)->create(['name' => ['lt' => 'Valdyba', 'en' => 'Board']]);
        $board->types()->attach($vusaType);

        ($this->seatIn)($board);
        ($this->seatIn)($this->institution);

        $coordinators = GetUserCoordinators::execute($this->rep->fresh());

        expect($coordinators)->toHaveCount(1)
            ->and($coordinators[0]['institutions'])->toBe([$this->institution->name]);
    });

    test('names nobody to a rep who sits only in VU SA bodies', function (): void {
        $vusaType = InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create();
        $this->institution->types()->attach($vusaType);

        ($this->seatIn)($this->institution);

        expect(GetUserCoordinators::execute($this->rep->fresh()))->toBeEmpty();
    });

    test('never names the coordinator as their own coordinator', function (): void {
        expect(GetUserCoordinators::execute($this->coordinator->fresh()))->toBeEmpty();
    });

    test('names nobody while the padalinys has no coordinator', function (): void {
        $this->managerDuty->responsibilityGrants()->get()->each->delete();
        ($this->seatIn)($this->institution);

        expect(GetUserCoordinators::execute($this->rep->fresh()))->toBeEmpty();
    });
});

describe('the coordinator is one tap away on rep screens (R-g)', function (): void {
    test('the ViSAK overview carries it, deferred', function (): void {
        $rep = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $this->tenant);

        asUserWithInertia($rep)->get(route('dashboard.atstovavimas'))->assertInertia(fn (Assert $page) => $page
            ->missing('coordinators')
            ->loadDeferredProps('secondary', fn (Assert $page) => $page->where('coordinators.0.name', 'Ona Koordinatorė'))
        );
    });

    test('the meeting record leaves the coordinators out, even among its optional panels', function (): void {
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();

        asUserWithInertia(makeAdminUser())->get(route('meetings.show', $meeting))->assertInertia(fn (Assert $page) => $page
            ->missing('coordinators')
            ->reloadOnly(['tasks', 'documents', 'pendingDocuments'], fn (Assert $page) => $page->missing('coordinators'))
        );
    });
});

test('coordinator presentation retains pronouns and the assignment name override', function (): void {
    $this->coordinator->update(['pronouns' => ['lt' => 'ji/jos', 'en' => 'she/her']]);
    $this->coordinator->dutiables()->where('duty_id', $this->managerDuty->id)->firstOrFail()
        ->update(['use_original_duty_name' => true]);

    expect(coordinatorCardFor($this->institution))
        ->toMatchArray(['pronouns' => ['lt' => 'ji/jos', 'en' => 'she/her'], 'use_original_duty_name' => true]);
});

test('resolving coordinators batches institutions, grants, and fallback email addresses', function (): void {
    $rep = User::factory()->create();
    $this->managerDuty->update(['email' => 'kontaktas@vusa.lt']);
    $parentType = DutyType::factory()->create();
    $childType = DutyType::factory()->create(['parent_id' => $parentType->id]);
    $addInstitutions = function (int $count) use ($rep, $parentType, $childType): void {
        foreach (Institution::factory()->for($this->tenant)->count($count)->create() as $institution) {
            $seat = Duty::factory()->for($institution)->create();
            $seat->assignRole(ResponsibilitySeeder::REPRESENTATION);
            $rep->duties()->attach($seat, ['start_date' => now()->subDay()]);

            $coordinatorDuty = Duty::factory()->for($institution)->create(['email' => null]);
            $coordinatorDuty->types()->attach($childType);
            $this->coordinator->duties()->attach($coordinatorDuty, ['start_date' => now()->subDay()]);
            ResponsibilityGrant::factory()->forDutyType($parentType)->forInstitution($institution)->create();
        }
    };
    $measure = function (int $expectedInstitutions) use ($rep): int {
        $viewer = $rep->fresh();
        GetUserCoordinators::execute($viewer);
        app(ResponsibilityResolver::class)->flush();
        $viewer->unsetRelation('current_or_upcoming_duties');
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $coordinators = GetUserCoordinators::execute($viewer);
            $queries = count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        expect($coordinators)->toHaveCount(1)
            ->and($coordinators[0]['email'])->toBe('kontaktas@vusa.lt')
            ->and($coordinators[0]['institutions'])->toHaveCount($expectedInstitutions);

        return $queries;
    };

    $addInstitutions(1);
    $small = $measure(1);
    $addInstitutions(4);

    expect($measure(5))->toBe($small);
});
