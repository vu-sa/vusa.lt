<?php

use App\Events\SeasonTreeBroadcast;
use App\Models\AdventDoor;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\Role;
use App\Models\SeasonUnlock;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\TreeOrnament;
use App\Models\User;
use App\Services\SeasonRewards;
use App\Settings\SeasonSettings;
use App\Support\AdventCalendar;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.timezone' => 'Europe/Vilnius']);
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00:00', 'Europe/Vilnius'));
    $settings = app(SeasonSettings::class);
    $settings->enabled = true;
    $settings->save();
    Event::fake([SeasonTreeBroadcast::class]);
});

function adventOrnament(array $overrides = []): array
{
    return array_replace(['kind' => 'straw', 'color' => null, 'string_length' => 54, 'x' => 0.5, 'y' => 0.6], $overrides);
}

/** A rep sitting in each given institution, green when it has a current check-in. */
function adventRep(Institution ...$institutions): User
{
    $user = User::factory()->create();

    foreach ($institutions as $institution) {
        $user->duties()->attach(Duty::factory()->for($institution)->create(), ['start_date' => today()->subMonth()]);
    }

    return $user;
}

function makeGreen(Institution $institution): void
{
    InstitutionCheckIn::factory()->for(User::factory()->create())->for($institution)
        ->create(['start_date' => today(), 'end_date' => today()->addWeek()]);
}

describe('doors', function (): void {
    test('a past or today\'s door opens once and its logo joins the collection', function (int $day): void {
        $user = User::factory()->create();
        $kind = AdventCalendar::kindFor($day);
        $url = route('api.v1.admin.seasonTree.ornament.save', 2026);

        asUser($user)->putJson($url, adventOrnament(['kind' => $kind]))->assertUnprocessable()->assertJsonValidationErrors('kind');

        asUser($user)->postJson(route('api.v1.admin.seasonTree.doors.open', [2026, $day]))->assertOk()
            ->assertJsonPath('data.day', $day)->assertJsonPath('data.kind', $kind)
            ->assertJsonPath('data.allowedKinds', fn (array $kinds): bool => in_array($kind, $kinds, true));
        asUser($user)->postJson(route('api.v1.admin.seasonTree.doors.open', [2026, $day]))->assertOk();

        $this->assertDatabaseCount('advent_doors', 1);
        asUser($user)->putJson($url, adventOrnament(['kind' => $kind]))->assertOk()->assertJsonPath('data.kind', $kind);
    })->with([1, 10]);

    test('future and out-of-range doors stay shut', function (int $day): void {
        asUser(User::factory()->create())->postJson(route('api.v1.admin.seasonTree.doors.open', [2026, $day]))
            ->assertUnprocessable()->assertJsonValidationErrors('day');

        $this->assertDatabaseCount('advent_doors', 0);
    })->with(['tomorrow' => 11, 'past the calendar' => 25]);

    test('doors open only in the current season', function (string $date, int $year): void {
        $this->travelTo(CarbonImmutable::parse($date, 'Europe/Vilnius'));

        asUser(User::factory()->create())->postJson(route('api.v1.admin.seasonTree.doors.open', [$year, 1]))
            ->assertUnprocessable()->assertJsonValidationErrors('day');
    })->with([
        'before the season' => ['2026-11-30 23:59:00', 2026],
        'another year' => ['2026-12-10 12:00:00', 2025],
        'after the season' => ['2027-01-07 00:00:00', 2026],
    ]);

    test('the last filled door\'s ornament can still be hung on Christmas Eve', function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-12-24 18:00:00', 'Europe/Vilnius'));
        $user = User::factory()->create();

        $opened = asUser($user)->postJson(route('api.v1.admin.seasonTree.doors.open', [2026, 22]))->assertOk()
            ->assertJsonPath('data.kind', 'logo-uki')->assertJsonPath('data.emblem.name', 'VU SA UKI')
            ->assertJsonStructure(['data' => ['emblem' => ['name', 'description', 'hung']]]);

        asUser($user)->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), adventOrnament(['kind' => 'logo-uki']))->assertOk();
        Event::assertDispatched(SeasonTreeBroadcast::class, fn (SeasonTreeBroadcast $event): bool => $event->broadcastAs() === 'ornament.saved'
            && $event->broadcastWith()['kind'] === 'logo-uki'
            && $event->broadcastWith()['emblem'] === $opened->json('data.emblem')
            && $event->broadcastWith()['emblem_locales']['en']['hung'] === 'hung the VU SA UKI sign');
    });

    test('doors still open after the tree locks', function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-12-27 09:00:00', 'Europe/Vilnius'));

        asUser(User::factory()->create())->postJson(route('api.v1.admin.seasonTree.doors.open', [2026, 22]))
            ->assertOk()->assertJsonPath('data.kind', 'logo-uki');
    });

    test('the page lists every door, keeping unopened ones a surprise', function (): void {
        $user = User::factory()->create();
        AdventDoor::factory()->for($user)->create(['day' => 4]);
        $other = User::factory()->create();
        AdventDoor::factory()->for($other)->create(['day' => 2]);
        TreeOrnament::factory()->for($other)->create(['kind' => 'logo-knf', 'color' => null]);

        asUser($user)->get(route('seasonTree.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('advent.today', 10)
            ->has('advent.doors', 24)
            ->where('advent.doors.3', ['day' => 4, 'kind' => 'logo-mf', 'opensAt' => '2026-12-04T00:00:00+02:00', 'opened' => true, 'empty' => false])
            ->where('advent.doors.0.kind', null)
            ->where('advent.doors.1.kind', null)
            ->has('emblems.logo-coins')
            ->has('emblems.logo-mf')
            ->has('emblems.logo-knf')
            ->missing('emblems.logo-varna')
            ->missing('emblems.logo-filf-sa')
            ->whereContains('mine.allowedKinds', ['logo-mf', 'logo-coins'])
            ->where('mine.allowedKinds', fn ($kinds): bool => ! $kinds->contains('logo-varna')));
    });

    test('a hung calendar kind remains selectable even without its door', function (): void {
        $user = User::factory()->create();
        TreeOrnament::factory()->for($user)->create(['kind' => 'logo-knf', 'color' => null]);

        asUser($user)->get(route('seasonTree.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('advent.doors.0.opened', false)
            ->where('advent.doors.0.kind', null)
            ->whereContains('mine.allowedKinds', ['logo-knf']));
    });

    test('an old tree has no calendar and earns nothing', function (): void {
        $this->travelTo(CarbonImmutable::parse('2027-02-01 12:00:00', 'Europe/Vilnius'));
        TreeOrnament::factory()->create(['year' => 2026]);

        asUser(User::factory()->create())->get(route('seasonTree.show', 2026))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('advent', null)->where('rewards', null));
    });
});

describe('earned looks', function (): void {
    test('everyone hangs plywood on twine with a straw card, and nothing finer', function (string $look, string $value): void {
        $user = User::factory()->create();
        $url = route('api.v1.admin.seasonTree.ornament.save', 2026);

        asUser($user)->putJson($url, adventOrnament(['kind' => 'bulb', 'color' => '#c82032', 'cord' => 'twine', 'border' => 'straw']))
            ->assertOk()->assertJsonPath('data.cord', 'twine')->assertJsonPath('data.finish', 'plywood');
        asUser($user)->putJson($url, adventOrnament(['kind' => 'bulb', 'color' => '#c82032', $look => $value]))
            ->assertUnprocessable()->assertJsonValidationErrors($look);
    })->with([['cord', 'candy'], ['border', 'juosta'], ['cord', 'beads']]);

    test('a material is for VU SA ornaments only', function (): void {
        asUser(User::factory()->create())->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), adventOrnament(['finish' => 'plywood']))
            ->assertOk();
        asUser(User::factory()->create())->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), adventOrnament(['finish' => 'gilded']))
            ->assertUnprocessable()->assertJsonValidationErrors('finish');
    });

    test('all your institutions green earns the personal looks, and they stay earned', function (): void {
        $tenant = Tenant::factory()->create(['type' => 'padalinys']);
        // A third institution in the padalinys stays red so the unit stays below 80 % (2/3) while personal hits 100 %.
        [$first, $second] = Institution::factory()->for($tenant)->count(3)->create();
        $user = adventRep($first, $second);
        AdventDoor::factory()->for($user)->create(['day' => 1]);
        $url = route('api.v1.admin.seasonTree.ornament.save', 2026);
        $gilded = adventOrnament(['kind' => 'logo-knf', 'finish' => 'gilded', 'cord' => 'ribbon', 'border' => 'snow']);
        makeGreen($first);

        asUser($user)->putJson($url, $gilded)->assertUnprocessable()->assertJsonValidationErrors('finish');
        asUser($user)->get(route('seasonTree.show'))->assertInertia(fn (Assert $page) => $page
            ->where('rewards.personal', ['green' => 1, 'total' => 2, 'unlocked' => false])
            ->where('mine.allowedLooks.finish', ['plywood']));

        makeGreen($second);
        asUser($user)->putJson($url, $gilded)->assertOk()->assertJsonPath('data.finish', 'gilded')
            ->assertJsonPath('data.cord', 'ribbon')->assertJsonPath('data.border', 'snow');
        $this->assertDatabaseHas('season_unlocks', ['user_id' => $user->id, 'year' => 2026, 'tier' => 'personal', 'tenant_id' => null]);

        // The institutions turn red again; the looks stay.
        InstitutionCheckIn::query()->delete();
        asUser($user)->get(route('seasonTree.show'))->assertInertia(fn (Assert $page) => $page
            ->where('rewards.personal.unlocked', true)->where('rewards.personal.green', 0)
            ->where('mine.allowedLooks.finish', ['plywood', 'gilded', 'porcelain']));
    });

    test('an inactive institution does not block the personal unlock', function (): void {
        $tenant = Tenant::factory()->create(['type' => 'padalinys']);
        $active = Institution::factory()->for($tenant)->create();
        $inactive = Institution::factory()->for($tenant)->create();
        $user = adventRep($active, $inactive);
        $inactive->forceFill(['archived_at' => now()])->saveQuietly();
        makeGreen($active);

        expect($user->current_duties()->pluck('institution_id'))->toContain($inactive->id);

        asUser($user)->get(route('seasonTree.show'))->assertInertia(fn (Assert $page) => $page
            ->where('rewards.personal', ['green' => 1, 'total' => 1, 'unlocked' => true]));
    });

    test('80 % of a padalinys green earns the padalinys looks for everyone in it, naming the padalinys', function (): void {
        $tenant = Tenant::factory()->create(['type' => 'padalinys', 'shortname' => 'VU SA TEST']);
        $institutions = Institution::factory()->for($tenant)->count(5)->create();
        // Their own institution stays red, so only the padalinys can earn them anything.
        $user = adventRep($institutions[4]);
        $institutions->take(3)->each(makeGreen(...));

        asUser($user)->get(route('seasonTree.show'))->assertInertia(fn (Assert $page) => $page
            ->where('rewards.padalinys', ['unlocked' => false, 'tenant' => null, 'tenants' => [['name' => 'VU SA TEST', 'green' => 3, 'total' => 5, 'needed' => 1]]])
            ->where('mine.allowedLooks.cord', ['twine']));

        makeGreen($institutions[3]);

        // Recording a check-in flushes the padalinys tally immediately, with no 10-minute wait.
        asUser($user)->get(route('seasonTree.show'))->assertInertia(fn (Assert $page) => $page
            ->where('rewards.padalinys.unlocked', true)->where('rewards.padalinys.tenant', 'VU SA TEST')
            ->where('rewards.padalinys.tenants.0.needed', 0)
            ->where('mine.allowedLooks.cord', ['twine', 'gold', 'beads']));
        expect(SeasonUnlock::query()->where('user_id', $user->id)->where('tier', 'padalinys')->value('tenant_id'))->toBe($tenant->id);
    });

    test('points at the viewer\'s own report tasks only while one is open for a counted institution', function (array $attributes, bool $counted, bool $expected): void {
        $tenant = Tenant::factory()->create(['type' => 'padalinys']);
        $institution = Institution::factory()->for($tenant)->create();
        $user = adventRep($institution);
        Task::factory()->create([
            'taskable_type' => MorphMap::alias(Institution::class),
            'taskable_id' => $institution->id,
            'action_type' => ActionType::PeriodicityGap,
            ...$attributes,
        ])->users()->attach($user);
        $institution->forceFill(['archived_at' => $counted ? null : now()])->saveQuietly();

        asUser($user)->get(route('seasonTree.show'))->assertInertia(fn (Assert $page) => $page
            ->where('rewards.tasks', ['mine' => $expected, 'padalinys' => false]));
    })->with([
        'an open one' => [[], true, true],
        'a completed one' => [['completed_at' => '2026-12-09'], true, false],
        'another type' => [['action_type' => ActionType::Manual], true, false],
        'an institution the metrics leave out' => [[], false, false],
    ]);

    test('points at the padalinys tasks for whoever may read them', function (): void {
        Role::create(['name' => 'Task reader', 'guard_name' => 'web'])->givePermissionTo('tasks.read.padalinys');
        $reader = makeTenantUserWithRole('Task reader', Tenant::query()->first());

        asUser($reader)->get(route('seasonTree.show'))->assertInertia(fn (Assert $page) => $page
            ->where('rewards.tasks', ['mine' => false, 'padalinys' => true]));
    });

    test('tiers returns early without querying the tally when both unlocks are already stored', function (): void {
        $tenant = Tenant::factory()->create(['type' => 'padalinys']);
        $institution = Institution::factory()->for($tenant)->create();
        $user = adventRep($institution);
        SeasonUnlock::query()->create(['year' => 2026, 'user_id' => $user->id, 'tier' => SeasonUnlock::PADALINYS, 'tenant_id' => $tenant->id, 'unlocked_at' => now()]);
        SeasonUnlock::query()->create(['year' => 2026, 'user_id' => $user->id, 'tier' => SeasonUnlock::PERSONAL, 'tenant_id' => null, 'unlocked_at' => now()]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $tiers = app(SeasonRewards::class)->tiers($user, 2026);
            $queries = collect(DB::getQueryLog())->pluck('query');
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        expect($tiers)->toBe([SeasonUnlock::PERSONAL, SeasonUnlock::PADALINYS])
            ->and($queries)->toHaveCount(1)
            ->and($queries->first())->toContain('season_unlocks');
    });

    test('tiers still records the other unlock when only one tier is stored', function (string $storedTier): void {
        $tenant = Tenant::factory()->create(['type' => 'padalinys']);
        $institution = Institution::factory()->for($tenant)->create();
        $user = adventRep($institution);
        makeGreen($institution);

        SeasonUnlock::query()->create([
            'year' => 2026,
            'user_id' => $user->id,
            'tier' => $storedTier,
            'tenant_id' => $storedTier === SeasonUnlock::PADALINYS ? $tenant->id : null,
            'unlocked_at' => now(),
        ]);

        $tiers = app(SeasonRewards::class)->tiers($user, 2026);

        expect($tiers)->toBe([SeasonUnlock::PERSONAL, SeasonUnlock::PADALINYS]);
        $this->assertDatabaseHas('season_unlocks', ['year' => 2026, 'user_id' => $user->id, 'tier' => SeasonUnlock::PERSONAL]);
        $this->assertDatabaseHas('season_unlocks', ['year' => 2026, 'user_id' => $user->id, 'tier' => SeasonUnlock::PADALINYS, 'tenant_id' => $tenant->id]);
    })->with([
        'personal stored, padalinys earned' => SeasonUnlock::PERSONAL,
        'padalinys stored, personal earned' => SeasonUnlock::PADALINYS,
    ]);
});

describe('card border', function (): void {
    test('is chosen with the greeting, must be earned, and leaves the ornament where it hangs', function (): void {
        $tenant = Tenant::query()->first();
        $institution = Institution::factory()->for($tenant)->create();
        $user = adventRep($institution);
        $ornament = TreeOrnament::factory()->for($user)->create(['hung_at' => now()->subHour()]);
        $settings = app(SeasonSettings::class);
        $settings->ornament_cooldown_hours = 24;
        $settings->save();
        $url = route('api.v1.admin.seasonTree.ornament.greeting', 2026);

        asUser($user)->patchJson($url, ['greeting' => 'Labas', 'border' => 'snow'])->assertUnprocessable()->assertJsonValidationErrors('border');

        makeGreen($institution);
        asUser($user)->patchJson($url, ['greeting' => 'Labas', 'border' => 'snow'])->assertOk()
            ->assertJsonPath('data.border', 'snow')->assertJsonPath('data.greeting', 'Labas');
        expect($ornament->fresh()->hung_at->equalTo($ornament->hung_at))->toBeTrue();

        // Without a border the card keeps the one it has.
        asUser($user)->patchJson($url, ['greeting' => 'Sveiki'])->assertOk()->assertJsonPath('data.border', 'snow');
    });
});
