<?php

use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Scenarios\ScenarioClock;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeUser($this->tenant);
    $this->admin->givePermissionTo('settings.update.*');
    $this->outsider = makeUser($this->tenant);
});

describe('unauthorized access', function (): void {
    test('a user without the settings role cannot read cadences', function (): void {
        asUser($this->outsider)->get(route('settings.cadences.index'))->assertForbidden();
    });

    test('a user without the settings role cannot create a global cadence', function (): void {
        asUser($this->outsider)->post(route('settings.cadences.store'), [
            'start_date' => '2025-07-01',
            'end_date' => '2026-06-30',
        ])->assertForbidden();

        expect(Cadence::count())->toBe(0);
    });

    test('a user without the settings role cannot delete a global cadence', function (): void {
        $cadence = Cadence::factory()->forYear(2025)->create();

        asUser($this->outsider)->delete(route('settings.cadences.destroy', $cadence))->assertForbidden();

        expect(Cadence::count())->toBe(1);
    });

    test('guests are redirected', function (): void {
        $this->get(route('settings.cadences.index'))->assertRedirect();
    });
});

describe('authorized access', function (): void {
    test('the index lists shared cadences', function (): void {
        $institution = Institution::factory()->create();
        $cadence = Cadence::factory()->forYear(2025)->create();
        $institution->cadenceStarts()->create(['cadence_id' => $cadence->id, 'date' => '2025-05-18']);

        asUserWithInertia($this->admin)->get(route('settings.cadences.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings/EditCadenceSettings')
                ->has('cadences', 1)
                ->where('cadences.0.start_date', '2025-07-01')
                ->missing('settings'));
    });

    test('an end date before the start is rejected', function (): void {
        asUser($this->admin)->post(route('settings.cadences.store'), [
            'start_date' => '2026-06-30',
            'end_date' => '2025-07-01',
        ])->assertSessionHasErrors('end_date');
    });

    test('two global cadences cannot share a start date', function (): void {
        Cadence::factory()->forYear(2025)->create();

        asUser($this->admin)->post(route('settings.cadences.store'), [
            'start_date' => '2025-07-01',
            'end_date' => '2026-07-31',
        ])->assertSessionHasErrors('start_date');

        expect(Cadence::count())->toBe(1);
    });

    test('a cadence may not overlap another of the same ladder', function (string $start, string $end, ?string $field): void {
        Cadence::factory()->forYear(2025)->create();
        $moved = Cadence::factory()->forYear(2030)->create();
        $dates = ['start_date' => $start, 'end_date' => $end];
        $assert = fn (TestResponse $response) => $field === null ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors($field);

        $assert(asUser($this->admin)->patch(route('settings.cadences.update', $moved), $dates));
        $moved->delete();
        $assert(asUser($this->admin)->post(route('settings.cadences.store'), $dates));
    })->with([
        'starts on the last day' => ['2026-06-30', '2027-06-29', 'start_date'],
        'ends on the first day' => ['2024-07-01', '2025-07-01', 'end_date'],
        'wraps around it' => ['2025-01-01', '2026-12-31', 'end_date'],
        'inside it' => ['2025-09-01', '2025-12-31', 'start_date'],
        'the day after' => ['2026-07-01', '2027-06-30', null],
        'until the day before' => ['2024-07-01', '2025-06-30', null],
    ]);

    test('updating a row does not collide with its own start date', function (): void {
        $cadence = Cadence::factory()->forYear(2025)->create();

        asUser($this->admin)->patch(route('settings.cadences.update', $cadence), [
            'start_date' => '2025-07-01',
            'end_date' => '2026-06-30',
        ])->assertRedirect()->assertSessionHasNoErrors();
    });

    test('a cadence can be edited', function (): void {
        $cadence = Cadence::factory()->forYear(2025)->create();

        asUser($this->admin)->patch(route('settings.cadences.update', $cadence), [
            'start_date' => '2025-05-18',
            'end_date' => '2026-05-17',
        ])->assertRedirect();

        expect($cadence->refresh()->start_date->toDateString())->toBe('2025-05-18');
    });

    test('a cadence can be deleted', function (): void {
        $cadence = Cadence::factory()->forYear(2025)->create();

        asUser($this->admin)->delete(route('settings.cadences.destroy', $cadence))->assertRedirect();

        expect(Cadence::count())->toBe(0);
    });

    test('only the shared dates are writable', function (): void {
        asUser($this->admin)->post(route('settings.cadences.store'), [
            'start_date' => '2025-07-01',
            'end_date' => '2026-06-30',
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect(Cadence::query()->sole()->label)->toBe('2025–2026');
    });
});

describe('institution starts', function (): void {
    beforeEach(function (): void {
        $this->institution = Institution::factory()->for($this->tenant)->create();
        $this->editor = makeUser($this->tenant);
        $this->editor->givePermissionTo(['institutions.update.padalinys', 'institutions.read.padalinys']);
        $this->cadence = Cadence::factory()->forYear(2025)->create();
    });

    test('creates updates and removes a date on the shared cadence', function (): void {
        $data = ['cadence_id' => $this->cadence->id, 'date' => '2025-05-18'];
        $url = route('institutions.cadenceStarts.store', $this->institution);
        asUser($this->outsider)->post($url, $data)->assertForbidden();
        asUser($this->editor)->post($url, $data)->assertRedirect()->assertSessionHasNoErrors();

        $start = $this->institution->cadenceStarts()->sole();
        asUser($this->editor)->post($url, $data)->assertSessionHasErrors('cadence_id');
        asUser($this->editor)->patch(route('institutions.cadenceStarts.update', [$this->institution, $start]), [
            ...$data, 'date' => '2025-06-02',
        ])->assertRedirect()->assertSessionHasNoErrors();
        expect($start->fresh()->date->toDateString())->toBe('2025-06-02');

        $another = Institution::factory()->for($this->tenant)->create();
        asUser($this->editor)->delete(route('institutions.cadenceStarts.destroy', [$another, $start]))->assertNotFound();
        asUser($this->editor)->delete(route('institutions.cadenceStarts.destroy', [$this->institution, $start]))->assertRedirect();
        expect($this->institution->cadenceStarts()->count())->toBe(0);
    });

    test('uses the meeting date and skips a move that would reverse the starts', function (): void {
        $next = Cadence::factory()->forYear(2026)->create();
        $meeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => '2025-05-18 10:00']);
        $this->editor->givePermissionTo('meetings.read.padalinys');
        $this->institution->cadenceStarts()->create(['cadence_id' => $next->id, 'date' => '2026-05-18']);
        $url = route('institutions.cadenceStarts.store', $this->institution);

        asUser($this->editor)->post($url, ['cadence_id' => $this->cadence->id, 'date' => '2026-05-19'])
            ->assertSessionHasErrors('date');
        asUser($this->editor)->post($url, [
            'cadence_id' => $this->cadence->id, 'date' => '2025-06-01', 'meeting_id' => $meeting->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $start = $this->institution->cadenceStarts()->where('cadence_id', $this->cadence->id)->sole();
        expect($start->date->toDateString())->toBe('2025-05-18');

        $meeting->update(['start_time' => '2025-06-02 10:00']);
        expect($start->fresh()->date->toDateString())->toBe('2025-06-02');
        $meeting->update(['start_time' => '2026-05-19 10:00']);
        expect($meeting->fresh()->start_time->toDateString())->toBe('2026-05-19')
            ->and($start->fresh()->date->toDateString())->toBe('2025-06-02');

        $meeting->delete();
        expect($start->fresh()->date->toDateString())->toBe('2025-06-02');
        asUser($this->editor)->getJson(route('api.v1.admin.institutions.cadenceStarts.index', $this->institution))
            ->assertOk()->assertJsonPath('data.0.start_meeting', null);
    });

    test('keeps the meeting link unless it is removed on purpose', function (): void {
        $other = Institution::factory()->for(Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail())->create();
        $meeting = Meeting::factory()->hasAttached($other)->create(['start_time' => '2025-05-18 10:00']);
        $start = $this->institution->cadenceStarts()->create([
            'cadence_id' => $this->cadence->id, 'date' => '2025-05-18', 'meeting_id' => $meeting->id,
        ]);
        $url = route('institutions.cadenceStarts.update', [$this->institution, $start]);

        asUser($this->editor)->getJson(route('api.v1.admin.institutions.cadenceStarts.index', $this->institution))
            ->assertOk()->assertJsonPath('data.0.start_meeting', null)->assertJsonPath('data.0.has_meeting', true);
        asUser($this->editor)->patch($url, ['cadence_id' => $this->cadence->id, 'date' => '2025-06-01'])->assertSessionHasNoErrors();
        expect($start->fresh())->meeting_id->toBe($meeting->id)->date->toDateString()->toBe('2025-05-18');

        asUser($this->editor)->patch($url, ['cadence_id' => $this->cadence->id, 'date' => '2025-06-01', 'meeting_id' => null])->assertSessionHasNoErrors();
        expect($start->fresh())->meeting_id->toBeNull()->date->toDateString()->toBe('2025-06-01');
    });

    test('refuses to leave the starts out of order when one goes or the shared dates change', function (): void {
        $next = Cadence::factory()->forYear(2026)->create();
        $first = $this->institution->cadenceStarts()->create(['cadence_id' => $this->cadence->id, 'date' => '2025-05-01']);
        $this->institution->cadenceStarts()->create(['cadence_id' => $next->id, 'date' => '2025-06-01']);

        asUser($this->editor)->delete(route('institutions.cadenceStarts.destroy', [$this->institution, $first]))
            ->assertRedirect()->assertSessionHas('error', __('cadences.validation.start_order'));
        expect($first->fresh())->not->toBeNull();

        $earlier = Cadence::factory()->forYear(2024)->create();
        asUser(makeAdminUser())->patch(route('settings.cadences.update', $earlier), ['start_date' => '2025-05-20', 'end_date' => '2025-06-30'])
            ->assertSessionHasErrors('start_date');
        expect($earlier->fresh()->start_date->toDateString())->toBe('2024-07-01');
    });

    test('an archived institution keeps its start when the meeting moves', function (): void {
        $meeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => '2025-05-18 10:00']);
        $start = $this->institution->cadenceStarts()->create([
            'cadence_id' => $this->cadence->id, 'date' => '2025-05-18', 'meeting_id' => $meeting->id,
        ]);
        DB::table('institutions')->where('id', $this->institution->id)->update(['archived_at' => now()]);

        $meeting->fresh()->update(['start_time' => '2025-06-02 10:00']);
        expect($start->fresh()->date->toDateString())->toBe('2025-05-18');
    });

    test('cannot attach a meeting the source editor cannot view', function (): void {
        $other = Institution::factory()->for(Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail())->create();
        $meeting = Meeting::factory()->hasAttached($other)->create(['start_time' => '2025-05-18 10:00']);

        asUser($this->editor)->post(route('institutions.cadenceStarts.store', $this->institution), [
            'cadence_id' => $this->cadence->id, 'meeting_id' => $meeting->id,
        ])->assertForbidden();
        expect($this->institution->cadenceStarts()->count())->toBe(0);
    });
});

test('replaces editable followers while preserving omitted followers the actor cannot edit', function (): void {
    $sourceTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
    $source = Institution::factory()->for($sourceTenant)->create();
    $editable = Institution::factory()->for($this->tenant)->create([
        'name' => ['lt' => 'Studentų taryba', 'en' => 'Student council'],
    ]);
    $locked = Institution::factory()->for($sourceTenant)->create(['cadence_institution_id' => $source->id]);
    $duty = Duty::factory()->for($editable)->create();
    $actor = makeUser($this->tenant);
    $actor->givePermissionTo(['institutions.read.padalinys', 'institutions.update.padalinys', 'duties.update.padalinys']);
    $url = route('institutions.cadenceFollowers.update', $source);

    asUser($actor)->put($url, ['duty_ids' => [$duty->id], 'institution_ids' => []])->assertForbidden();
    $actor->givePermissionTo('institutions.read.*');
    ScenarioClock::startFreshRequest();

    asUser($actor)->put($url, ['duty_ids' => [$duty->id], 'institution_ids' => [$locked->id]])->assertForbidden();
    expect($duty->fresh()->cadence_institution_id)->toBeNull();

    asUser($actor)->put($url, ['duty_ids' => [$duty->id], 'institution_ids' => [$editable->id]])
        ->assertRedirect()->assertSessionHasNoErrors();
    expect($duty->fresh()->cadence_institution_id)->toBe($source->id)
        ->and($editable->fresh()->cadence_institution_id)->toBe($source->id);

    $followers = asUser($actor)->getJson(route('api.v1.admin.institutions.cadenceFollowers.index', $source))
        ->assertOk()->json('data.cadenceFollowers');
    expect(collect($followers['duties'])->firstWhere('id', $duty->id)['context'])->toBe((string) $editable->name)
        ->and(collect($followers['institutions'])->firstWhere('id', $editable->id)['context'])->toBe($this->tenant->shortname);

    asUser($actor)->put($url, ['duty_ids' => [], 'institution_ids' => [$source->id]])
        ->assertSessionHasErrors('institution_ids.0');
    asUser($actor)->put($url, ['duty_ids' => [], 'institution_ids' => []])->assertRedirect()->assertSessionHasNoErrors();
    expect($duty->fresh()->cadence_institution_id)->toBeNull()
        ->and($editable->fresh()->cadence_institution_id)->toBeNull()
        ->and($locked->fresh()->cadence_institution_id)->toBe($source->id);
});

test('migration refuses uncovered cadences, follows the overlap and keeps only the secretaries that were in force', function (): void {
    $default = DB::getDefaultConnection();
    $connection = 'cadence_migration_test';
    config(["database.connections.{$connection}" => [
        'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
    ]]);
    DB::setDefaultConnection($connection);

    try {
        foreach (['institutions', 'duties', 'meetings', 'users'] as $name) {
            Schema::create($name, fn (Blueprint $table) => $table->ulid('id')->primary());
        }
        Schema::create('cadences', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUlid('start_meeting_id')->nullable()->constrained('meetings')->nullOnDelete();
            $table->foreignUlid('end_meeting_id')->nullable()->constrained('meetings')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->unique(['institution_id', 'start_date']);
            $table->timestamps();
        });
        Schema::create('institution_secretaries', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('cadence_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['institution_id', 'cadence_id', 'user_id']);
            $table->timestamps();
        });
        Schema::create('goals', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('cadence_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        [$institution, $meeting, $shared, $own, $user, $other, $replaced, $late] = array_map(fn (): string => (string) Str::ulid(), range(1, 8));
        DB::table('institutions')->insert(['id' => $institution]);
        DB::table('meetings')->insert(['id' => $meeting]);
        DB::table('users')->insert([['id' => $user], ['id' => $other], ['id' => $replaced]]);
        DB::table('cadences')->insert([
            'id' => $own, 'institution_id' => $institution, 'start_meeting_id' => $meeting,
            'start_date' => '2025-05-18', 'end_date' => '2026-05-17',
        ]);
        $migration = require database_path('migrations/2026_12_29_000000_move_institution_cadences_to_starts.php');

        expect(fn () => $migration->up())->toThrow(RuntimeException::class, 'overlaps no shared cadence')
            ->and(Schema::hasTable('cadence_starts'))->toBeFalse()
            ->and(Schema::hasColumn('duties', 'cadence_institution_id'))->toBeFalse()
            ->and(DB::table('cadences')->count())->toBe(1);

        $earlier = (string) Str::ulid();
        DB::table('cadences')->insert([
            ['id' => $shared, 'institution_id' => null, 'start_date' => '2025-07-01', 'end_date' => '2026-06-30'],
            ['id' => $earlier, 'institution_id' => null, 'start_date' => '2024-07-01', 'end_date' => '2025-06-30'],
            ['id' => $late, 'institution_id' => $institution, 'start_date' => '2025-01-15', 'end_date' => '2025-05-17'],
        ]);
        foreach ([[$shared, $user], [$shared, $replaced], [$own, $user], [$own, $other]] as [$cadenceId, $userId]) {
            DB::table('institution_secretaries')->insert([
                'id' => (string) Str::ulid(), 'institution_id' => $institution, 'cadence_id' => $cadenceId, 'user_id' => $userId,
            ]);
        }

        $migration->up();

        expect(DB::table('cadences')->orderBy('start_date')->pluck('id')->all())->toBe([$earlier, $shared])
            ->and(DB::table('cadence_starts')->where(['cadence_id' => $earlier, 'date' => '2025-01-15'])->exists())->toBeTrue()
            ->and(Schema::hasColumn('cadences', 'institution_id'))->toBeFalse()
            ->and(DB::table('cadence_starts')->where([
                'cadence_id' => $shared, 'institution_id' => $institution, 'date' => '2025-05-18', 'meeting_id' => $meeting,
            ])->exists())->toBeTrue()
            ->and(DB::table('institution_secretaries')->where('cadence_id', $shared)->orderBy('user_id')->pluck('user_id')->all())->toBe(collect([$user, $other])->sort()->values()->all());

        DB::table('meetings')->where('id', $meeting)->delete();
        expect(DB::table('cadence_starts')->where('cadence_id', $shared)->sole()->meeting_id)->toBeNull()
            ->and(DB::table('cadence_starts')->where('cadence_id', $shared)->sole()->date)->toBe('2025-05-18');

        $migration->down();

        expect(Schema::hasColumns('cadences', ['institution_id', 'start_meeting_id', 'end_meeting_id']))->toBeTrue()
            ->and(Schema::hasTable('cadence_starts'))->toBeFalse()
            ->and(DB::table('institution_secretaries')->count())->toBe(2);
    } finally {
        DB::setDefaultConnection($default);
        DB::purge($connection);
    }
});
