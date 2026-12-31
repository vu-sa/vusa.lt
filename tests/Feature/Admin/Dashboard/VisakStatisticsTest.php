<?php

use App\Actions\Visak\GetTenantMeetingStatistics;
use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use App\Enums\InstitutionScope;
use App\Enums\MeetingType;
use App\Enums\ResponsibilityPurpose;
use App\Enums\TenantType;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\InstitutionLink;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use App\Services\AdminNavigation\AdminNavigationCatalog;
use App\Settings\AtstovavimasSettings;
use App\Support\AgendaTemplates\StaffEvaluationTemplate;
use Carbon\CarbonImmutable;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\Fluent\AssertableJson as JsonAssert;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo('2026-10-20 12:00:00');
    $this->withSession(['lang' => 'lt']);
    Cadence::query()->delete();
    $this->cadence = Cadence::factory()->forYear(2026)->create();
    $this->tenant = Tenant::factory()->create(['shortname' => 'A padalinys']);
    $this->coordinator = makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $this->tenant);

    $this->root = InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create();
    $this->council = InstitutionType::factory()->for($this->root, 'parent')
        ->create(['title' => ['lt' => 'Taryba', 'en' => 'Council']]);
    $this->committee = InstitutionType::factory()->for($this->root, 'parent')
        ->create([
            'title' => ['lt' => 'SPK', 'en' => 'Study committee'],
            'short_name' => ['lt' => 'SPK', 'en' => 'SPC'],
        ]);
    $settings = app(AtstovavimasSettings::class);
    $settings->student_rep_root_type_id = $this->root->id;
    $settings->per_body_type_ids = [$this->committee->id];
    $settings->save();
    AtstovavimasSettings::clearStudentRepTypeCache();
});

function visakStatisticsInstitution(Tenant $tenant, InstitutionType $type, string $name): Institution
{
    return Institution::factory()->for($tenant)->hasAttached($type, [], 'types')
        ->create(['name' => ['lt' => $name, 'en' => $name]]);
}

function visakStatisticsWorkbook(TestResponse $response): Spreadsheet
{
    $file = tempnam(sys_get_temp_dir(), 'visak-');
    try {
        file_put_contents($file, $response->streamedContent());

        return (new Xlsx)->load($file);
    } finally {
        unlink($file);
    }
}

function visakStatisticsData(User $actor, string $group, array $query = []): JsonAssert
{
    $response = asUser($actor)->getJson(route('api.v1.admin.visak.statistics', ['group' => $group, ...$query]))
        ->assertOk()->assertJsonPath('success', true);

    return JsonAssert::fromArray($response->json('data'));
}

test('an empty period without visible institutions returns every chart outcome bucket', function (): void {
    $from = CarbonImmutable::parse('2000-01-01', 'Europe/Vilnius');
    $result = GetTenantMeetingStatistics::execute(User::factory()->create(), [], $from, $from->addMonth());

    expect($result['totals']['meetings_count'])->toBe(0)
        ->and($result['outcomes']['totals'])->toBe([
            'aligned' => 0, 'misaligned' => 0, 'mixed' => 0, 'neutral' => 0, 'unknown' => 0, 'discussed' => 0, 'deferred' => 0,
        ]);
});

test('statistics sends filter options without preloading chart data', function (): void {
    $older = Cadence::factory()->forYear(2025)->create();
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Statistikos SPK');
    $institution->cadenceStarts()->create(['cadence_id' => $this->cadence->id, 'date' => '2026-09-01']);

    asUserWithInertia($this->coordinator)->get(route('dashboard.atstovavimas.statistika'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard/ShowAtstovavimasStatistika')
            ->whereType('tenantOptions', 'array')
            ->whereAllType(['tenantOptions.0.id' => 'integer', 'tenantOptions.0.shortname' => 'string', 'tenantOptions.0.type' => 'string'])
            ->whereType('selectedTenantIds', 'array')
            ->where('selectedTenantIds', [$this->tenant->id])
            ->whereType('typeOptions', 'array')
            ->has('typeOptions', 2, fn (Assert $type) => $type
                ->whereAllType(['id' => 'integer', 'title' => 'string', 'short_name' => 'string', 'per_body' => 'boolean'])
                ->where('id', $this->committee->id)
                ->where('short_name', 'SPK')
                ->where('per_body', true))
            ->where('typeOptions.1.id', $this->council->id)
            ->where('typeOptions.1.short_name', null)
            ->where('typeOptions.1.per_body', false)
            ->whereType('selectedTypeIds', 'array')
            ->where('selectedTypeIds', [])
            ->whereType('cadenceOptions', 'array')
            ->has('cadenceOptions', 2)
            ->whereAllType(['cadenceOptions.0.id' => 'string', 'cadenceOptions.0.label' => 'string', 'cadenceOptions.0.start_date' => 'string', 'cadenceOptions.0.end_date' => 'string'])
            ->where('cadenceOptions.0.id', $this->cadence->id)
            ->where('cadenceOptions.1.id', $older->id)
            ->whereType('period', 'array')
            ->whereAllType(['period.cadence_id' => 'string', 'period.label' => 'string', 'period.from' => 'string', 'period.to' => 'string'])
            ->where('period', ['cadence_id' => $this->cadence->id, 'label' => '2026–2027', 'from' => '2026-07-01', 'to' => '2026-10-20'])
            ->whereType('canViewStatistics', 'boolean')
            ->where('canViewStatistics', true)
            ->whereType('canScopeStatusHistoryByType', 'boolean')
            ->where('canScopeStatusHistoryByType', false)
            ->missing('statistics')
            ->etc());

    visakStatisticsData($this->coordinator, 'coverage')
        ->missing('outcomes')
        ->whereAllType(['period.cadence_id' => 'string', 'period.label' => 'string', 'period.from' => 'string', 'period.to' => 'string'])
        ->has('types', 2, fn (JsonAssert $type) => $type
            ->whereAllType(['id' => 'integer', 'title' => 'string', 'short_name' => 'string', 'per_body' => 'boolean'])
            ->where('short_name', 'SPK')
            ->where('per_body', true))
        ->has('tenants', 1, fn (JsonAssert $tenant) => $tenant
            ->whereAllType([
                'id' => 'integer', 'shortname' => 'string', 'meetings_count' => 'integer', 'cells' => 'array', 'representatives' => 'array',
                'duties_total' => 'integer', 'duties_vacant' => 'integer', 'institutions' => 'array',
            ])
            ->has('cells', 1, fn (JsonAssert $cell) => $cell->whereAllType([
                'type_id' => 'integer', 'state' => 'string', 'meetings_count' => 'integer', 'institutions_total' => 'integer',
                'met' => 'integer', 'declared_none' => 'integer', 'no_info' => 'integer',
                'duties_total' => 'integer', 'duties_vacant' => 'integer',
            ]))
            ->whereAllType([
                'representatives.total' => 'integer', 'representatives.active_last_30_days' => 'integer',
                'representatives.active_last_7_days' => 'integer', 'representatives.active_8_to_30_days' => 'integer',
                'representatives.inactive_over_30_days' => 'integer', 'representatives.never_logged_in' => 'integer',
            ])
            ->has('institutions', 1, fn (JsonAssert $row) => $row->whereAllType([
                'id' => 'string', 'name' => 'string', 'type_id' => 'integer', 'state' => 'string',
                'activity_status' => 'string', 'meetings_count' => 'integer',
                'active_representatives' => 'integer', 'representatives' => 'array',
                'duties_total' => 'integer', 'duties_vacant' => 'integer',
            ])))
        ->has('totals', fn (JsonAssert $totals) => $totals
            ->whereAllType([
                'meetings_count' => 'integer', 'joint_meetings_count' => 'integer', 'institutions_total' => 'integer', 'met' => 'integer',
                'declared_none' => 'integer', 'no_info' => 'integer', 'duties_total' => 'integer', 'duties_vacant' => 'integer',
            ])
            ->whereType('representatives', 'array')
            ->whereAllType([
                'representatives.total' => 'integer', 'representatives.active_last_30_days' => 'integer',
                'representatives.active_last_7_days' => 'integer', 'representatives.active_8_to_30_days' => 'integer',
                'representatives.inactive_over_30_days' => 'integer', 'representatives.never_logged_in' => 'integer',
            ]));

    visakStatisticsData($this->coordinator, 'coverage', ['lang' => 'en'])
        ->where('types', [
            ['id' => $this->council->id, 'title' => 'Council', 'short_name' => null, 'per_body' => false],
            ['id' => $this->committee->id, 'title' => 'Study committee', 'short_name' => 'SPC', 'per_body' => true],
        ]);
});

test('coverage flags each representative with can_view per viewer outside the shared cache', function (): void {
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Informatikos SPK');
    $duty = Duty::factory()->for($institution)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
    $rep = User::factory()->create(['name' => 'Ona Atstovė']);
    $duty->users()->attach($rep, ['start_date' => '2026-07-01', 'end_date' => null]);

    // A viewer who can read institutions (and therefore statistics) but not users.
    $statsReaderOnly = makeTenantUserWithPermissions(['institutions.read.padalinys', 'meetings.read.padalinys'], $this->tenant);

    // Warm the shared cache as the coordinator (who CAN view users in this tenant).
    visakStatisticsData($this->coordinator, 'coverage')
        ->where('tenants.0.institutions.0.representatives.0.id', $rep->id)
        ->where('tenants.0.institutions.0.representatives.0.can_view', true);

    // The cached response must still evaluate can_view for the second viewer individually.
    visakStatisticsData($statsReaderOnly, 'coverage')
        ->where('tenants.0.institutions.0.representatives.0.id', $rep->id)
        ->where('tenants.0.institutions.0.representatives.0.can_view', false);
});

test('states use inclusive calendar days and roll up to the first matching root child', function (): void {
    $nested = InstitutionType::factory()->for($this->committee, 'parent')->create();
    $met = visakStatisticsInstitution($this->tenant, $nested, 'A SPK');
    $met->types()->attach($this->council);
    $alsoMet = visakStatisticsInstitution($this->tenant, $nested, 'B SPK');
    $noInfo = visakStatisticsInstitution($this->tenant, $this->committee, 'C SPK');
    $declared = visakStatisticsInstitution($this->tenant, $this->council, 'D taryba');

    $shared = Meeting::factory()->hasAttached($met)->create(['start_time' => '2026-10-01 00:00:00']);
    $shared->institutions()->attach($alsoMet);
    Meeting::factory()->hasAttached($met)->create(['start_time' => '2026-10-20 23:59:59']);
    Meeting::factory()->hasAttached($noInfo)->create(['start_time' => '2026-09-30 23:59:59']);
    Meeting::factory()->hasAttached($noInfo)->create(['start_time' => '2026-10-21 00:00:00']);
    InstitutionCheckIn::factory()->for($declared)->for($this->coordinator, 'user')->create([
        'start_date' => '2026-09-27', 'end_date' => '2026-10-01',
    ]);
    InstitutionCheckIn::factory()->for($noInfo)->for($this->coordinator, 'user')->create([
        'start_date' => '2026-09-27', 'end_date' => '2026-09-30',
    ]);

    visakStatisticsData($this->coordinator, 'coverage', ['from' => '2026-10-01', 'to' => '2027-12-31'])
        ->where('period.from', '2026-10-01')
        ->where('period.to', '2026-10-20')
        ->where('types', [
            ['id' => $this->committee->id, 'title' => 'SPK', 'short_name' => 'SPK', 'per_body' => true],
            ['id' => $this->council->id, 'title' => 'Taryba', 'short_name' => null, 'per_body' => false],
        ])
        ->where('tenants.0.cells', [
            ['type_id' => $this->committee->id, 'state' => 'met', 'meetings_count' => 2, 'institutions_total' => 3, 'met' => 2, 'declared_none' => 0, 'no_info' => 1, 'duties_total' => 0, 'duties_vacant' => 0],
            ['type_id' => $this->council->id, 'state' => 'declared_none', 'meetings_count' => 0, 'institutions_total' => 1, 'met' => 0, 'declared_none' => 1, 'no_info' => 0, 'duties_total' => 0, 'duties_vacant' => 0],
        ])
        ->where('tenants.0.institutions.0.type_id', $this->committee->id)
        ->where('tenants.0.institutions.0.meetings_count', 2)
        ->where('tenants.0.institutions.1.meetings_count', 1)
        ->where('tenants.0.institutions.2.state', 'no_info')
        ->where('tenants.0.institutions.3.state', 'declared_none')
        ->where('totals.meetings_count', 2)
        ->where('totals.joint_meetings_count', 1)
        ->where('totals.institutions_total', 4);
});

test('filtering by a column scopes institutions, meetings, duties and current representatives on the page and in the workbook', function (): void {
    $nested = InstitutionType::factory()->for($this->committee, 'parent')->create();
    $committee = visakStatisticsInstitution($this->tenant, $nested, 'Statistikos SPK');
    $council = visakStatisticsInstitution($this->tenant, $this->council, 'Fakulteto taryba');
    $rootOnly = visakStatisticsInstitution($this->tenant, $this->root, 'Kita institucija');
    foreach ([$committee, $council, $rootOnly] as $institution) {
        Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-10-01 12:00:00']);
        $duty = Duty::factory()->for($institution)->create();
        grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
        User::factory()->create(['last_action' => now()->subDay()])
            ->duties()->attach($duty, ['start_date' => '2026-09-01']);
    }

    $query = ['type_ids' => [999999, $this->root->id, $nested->id, $this->committee->id]];
    visakStatisticsData($this->coordinator, 'coverage')
        ->where('totals.institutions_total', 3)
        ->where('totals.representatives.total', 3);

    asUserWithInertia($this->coordinator)->get(route('dashboard.atstovavimas.statistika', $query))
        ->assertInertia(fn (Assert $page) => $page->where('selectedTypeIds', [$this->committee->id])->etc());

    visakStatisticsData($this->coordinator, 'coverage', ['type_ids' => [$this->committee->id]])
        ->where('types', [
            ['id' => $this->committee->id, 'title' => 'SPK', 'short_name' => 'SPK', 'per_body' => true],
        ])
        ->has('tenants', 1)
        ->has('tenants.0.cells', 1)
        ->has('tenants.0.institutions', 1)
        ->whereAll([
            'tenants.0.cells.0.type_id' => $this->committee->id,
            'tenants.0.cells.0.meetings_count' => 1,
            'tenants.0.institutions.0.id' => $committee->id,
            'tenants.0.institutions.0.active_representatives' => 1,
            'tenants.0.duties_total' => 1,
            'tenants.0.representatives.total' => 1,
            'totals.institutions_total' => 1,
            'totals.meetings_count' => 1,
            'totals.duties_total' => 1,
            'totals.representatives.total' => 1,
        ]);

    $workbook = visakStatisticsWorkbook(asUser($this->coordinator)
        ->get(route('dashboard.atstovavimas.statistika.export', $query))
        ->assertOk());

    expect(array_column($workbook->getSheet(0)->toArray(), 1))->toBe(['Institucijos tipas', 'SPK'])
        ->and(array_column($workbook->getSheet(1)->toArray(), 2))->toBe(['Institucija', 'Statistikos SPK'])
        ->and(array_column($workbook->getSheet(2)->toArray(formatData: false), 1))->toBe(['Iš viso', 1, 1]);
});

test('an unknown type falls back to the unfiltered statistics', function (): void {
    visakStatisticsInstitution($this->tenant, $this->committee, 'Statistikos SPK');
    visakStatisticsInstitution($this->tenant, $this->root, 'Kita institucija');
    $query = ['type_ids' => [999999]];

    asUserWithInertia($this->coordinator)->get(route('dashboard.atstovavimas.statistika', $query))
        ->assertInertia(fn (Assert $page) => $page->where('selectedTypeIds', [])->etc());
    asUser($this->coordinator)->getJson(route('api.v1.admin.visak.statistics', ['group' => 'coverage', ...$query]))
        ->assertUnprocessable()->assertJsonValidationErrors('type_ids.0');
    visakStatisticsData($this->coordinator, 'coverage')->has('tenants.0.institutions', 2);

});

test('a foreign selection falls back to the actor’s visible units on the page and in the workbook', function (): void {
    $foreign = Tenant::factory()->create(['shortname' => 'B padalinys']);
    visakStatisticsInstitution($this->tenant, $this->committee, 'Vietinė institucija');
    visakStatisticsInstitution($foreign, $this->committee, 'Svetima institucija');
    $globalCoordinator = makeTenantUserWithRole(ResponsibilitySeeder::CENTRAL_REP_VIEWER, $this->tenant);
    $query = ['tenant_ids' => [$foreign->id]];
    $pageUrl = route('dashboard.atstovavimas.statistika', $query);
    $exportUrl = route('dashboard.atstovavimas.statistika.export', $query);

    visakStatisticsData($globalCoordinator, 'coverage', $query)->where('tenants.0.id', $foreign->id);

    asUserWithInertia($this->coordinator)->get($pageUrl)->assertInertia(fn (Assert $page) => $page
        ->where('selectedTenantIds', [$this->tenant->id])->etc());
    asUser($this->coordinator)->getJson(route('api.v1.admin.visak.statistics', ['group' => 'coverage', ...$query]))->assertForbidden();
    visakStatisticsData($this->coordinator, 'coverage')
        ->has('tenants', 1)
        ->where('tenants.0.institutions.0.name', 'Vietinė institucija');

    $rows = visakStatisticsWorkbook(asUser($this->coordinator)->get($exportUrl)->assertOk())
        ->getSheetByName('Institucijos')->toArray();

    expect(array_column($rows, 2))->toBe(['Institucija', 'Vietinė institucija']);
});

test('statistics is hidden in navigation and unavailable for export without visible units', function (): void {
    $rep = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $this->tenant);

    asUserWithInertia($rep)->get(route('dashboard.atstovavimas.statistika'))->assertInertia(fn (Assert $page) => $page
        ->where('canViewStatistics', false)
        ->where('tenantOptions', [])
        ->where('selectedTenantIds', [])
        ->missing('statistics')
        ->etc());
    asUser($rep)->getJson(route('api.v1.admin.visak.statistics', ['group' => 'coverage']))->assertForbidden();
    asUser($rep)->get(route('dashboard.atstovavimas.statistika.export'))->assertForbidden();

    $sectionKeys = fn (User $actor) => collect(app(AdminNavigationCatalog::class)->for($actor)['workspaces'])
        ->where('key', 'atstovavimas')->pluck('sections')->collapse()->pluck('key')->all();

    expect($sectionKeys($rep))->not->toContain('statistika')
        ->and($sectionKeys($this->coordinator))->toContain('statistika');
});

test('statistics rejects a start ID and reversed date filters', function (): void {
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Statistikos SPK');
    $override = $institution->cadenceStarts()->create(['cadence_id' => $this->cadence->id, 'date' => '2026-09-01']);

    asUser($this->coordinator)->getJson(route('dashboard.atstovavimas.statistika', ['cadence_id' => $override->id]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('cadence_id');

    asUser($this->coordinator)->getJson(route('dashboard.atstovavimas.statistika.export', [
        'from' => '2026-10-01', 'to' => '2026-09-01',
    ]))->assertUnprocessable()->assertJsonValidationErrors('to');
});

test('statistics falls back to the last twelve months and accepts an end date on its own', function (): void {
    $this->cadence->delete();

    asUserWithInertia($this->coordinator)->get(route('dashboard.atstovavimas.statistika', ['to' => '2026-09-30']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cadenceOptions', [])
            ->where('period.cadence_id', null)
            ->where('period.from', '2025-10-20')
            ->where('period.to', '2026-09-30')
            ->etc());
});

test('statistics counts vacancies by current holder presence and exports the same totals', function (): void {
    $other = Tenant::factory()->create(['shortname' => 'B padalinys']);
    $met = visakStatisticsInstitution($this->tenant, $this->committee, 'A SPK');
    $declared = visakStatisticsInstitution($this->tenant, $this->council, 'A taryba');
    $noInfo = visakStatisticsInstitution($other, $this->committee, 'B SPK');
    Meeting::factory()->hasAttached($met)->create(['start_time' => '2026-10-01 12:00:00']);
    InstitutionCheckIn::factory()->for($declared)->for($this->coordinator, 'user')->create([
        'start_date' => '2026-10-20', 'end_date' => '2026-11-01',
    ]);

    $shared = User::factory()->create(['last_action' => now()->subDays(3)]);
    $lessRecent = User::factory()->create(['last_action' => now()->subDays(14)]);
    $never = User::factory()->create(['last_action' => null]);
    foreach ([$met, $met, $noInfo] as $institution) {
        $duty = Duty::factory()->for($institution)->create(['places_to_occupy' => 3]);
        grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
        $shared->duties()->attach($duty, ['start_date' => '2026-09-01', 'end_date' => '2026-10-20']);
    }
    $duty = Duty::factory()->for($met)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
    $lessRecent->duties()->attach($duty, ['start_date' => '2026-09-01']);
    $never->duties()->attach($duty, ['start_date' => '2026-09-01']);

    $endedDuty = Duty::factory()->for($declared)->create();
    grantPurpose($endedDuty, ResponsibilityPurpose::StudentRepresentation);
    $shared->duties()->attach($endedDuty, ['start_date' => '2026-09-01', 'end_date' => '2026-10-19']);

    $emptyDuty = Duty::factory()->for($noInfo)->create();
    grantPurpose($emptyDuty, ResponsibilityPurpose::StudentRepresentation);
    $inactiveDuty = Duty::factory()->for($met)->archived()->create();
    grantPurpose($inactiveDuty, ResponsibilityPurpose::StudentRepresentation);
    Duty::factory()->for($noInfo)->create();

    $actor = makeTenantUserWithRole(ResponsibilitySeeder::CENTRAL_REP_VIEWER, $this->tenant);
    $query = ['tenant_ids' => [$other->id, $this->tenant->id]];

    visakStatisticsData($actor, 'coverage', $query)
        ->whereAll([
            'tenants.0.institutions.0.duties_total' => 3,
            'tenants.0.institutions.0.duties_vacant' => 0,
            'tenants.0.institutions.1.duties_total' => 1,
            'tenants.0.institutions.1.duties_vacant' => 1,
            'tenants.0.cells.0.duties_total' => 3,
            'tenants.0.cells.0.duties_vacant' => 0,
            'tenants.0.cells.1.duties_total' => 1,
            'tenants.0.cells.1.duties_vacant' => 1,
            'tenants.0.duties_total' => 4,
            'tenants.0.duties_vacant' => 1,
            'tenants.1.institutions.0.duties_total' => 2,
            'tenants.1.institutions.0.duties_vacant' => 1,
            'tenants.1.duties_total' => 2,
            'tenants.1.duties_vacant' => 1,
            'totals.duties_total' => 6,
            'totals.duties_vacant' => 2,
        ]);

    $response = asUser($actor)->get(route('dashboard.atstovavimas.statistika.export', $query))->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertDownload('visak-statistika-2026–2027-2026-10-20.xlsx');

    $workbook = visakStatisticsWorkbook($response);
    expect($workbook->getSheetNames())->toBe(['Pagal tipą', 'Institucijos', 'Atstovai', 'Sprendimai ir kokybė'])
        ->and($workbook->getSheet(0)->toArray(formatData: false))->toBe([
            ['Padalinys', 'Institucijos tipas', 'Būsena', 'Posėdžių skaičius'],
            ['A padalinys', 'SPK', 'Posėdžių buvo', 1],
            ['A padalinys', 'Taryba', 'Posėdžių nebuvo', 0],
            ['B padalinys', 'SPK', 'Nesupildyta', 'n/a'],
        ])
        ->and($workbook->getSheet(1)->toArray(formatData: false))->toBe([
            ['Padalinys', 'Institucijos tipas', 'Institucija', 'Būsena', 'Posėdžių skaičius', 'Aktyvių atstovų', 'Pareigybių', 'Neužimtų pareigybių'],
            ['A padalinys', 'SPK', 'A SPK', 'Posėdžių buvo', 1, 3, 3, 0],
            ['A padalinys', 'Taryba', 'A taryba', 'Posėdžių nebuvo', 0, 0, 1, 1],
            ['B padalinys', 'SPK', 'B SPK', 'Nesupildyta', 0, 1, 2, 1],
        ])
        ->and($workbook->getSheet(2)->toArray(formatData: false))->toBe([
            ['Padalinys', 'Iš viso', 'Aktyvūs per 30 d.', 'Aktyvūs per 7 d.', 'Niekada neprisijungę', 'Pareigybių', 'Neužimtų pareigybių'],
            ['A padalinys', 3, 2, 1, 1, 4, 1],
            ['B padalinys', 1, 1, 1, 0, 2, 1],
            ['Iš viso', 3, 2, 1, 1, 6, 2],
        ]);
});

test('statistics reconciles untyped Kitos meetings, evaluates historical staffing as of period end, and returns meeting analytics', function (): void {
    $previous = Cadence::factory()->forYear(2025)->create();
    $rootOnly = visakStatisticsInstitution($this->tenant, $this->root, 'VU Taryba');
    $council = visakStatisticsInstitution($this->tenant, $this->council, 'Fakulteto taryba');

    $timelyMeeting = Meeting::factory()->hasAttached($rootOnly)->create([
        'start_time' => '2026-10-10 10:00:00',
        'created_at' => '2026-10-12 10:00:00',
        'type' => MeetingType::InPerson,
    ]);
    $item = AgendaItem::factory()->for($timelyMeeting)->create([
        'type' => AgendaItemType::Voting,
    ]);
    Vote::factory()->for($item, 'agendaItem')->create([
        'student_vote' => 'positive',
        'decision' => 'positive',
        'student_benefit' => 'positive',
        'is_main' => true,
    ]);

    $lateMeeting = Meeting::factory()->hasAttached($council)->create([
        'start_time' => '2026-09-01 10:00:00',
        'created_at' => '2026-09-20 10:00:00',
        'type' => MeetingType::Email,
    ]);
    AgendaItem::factory()->for($lateMeeting)->create([
        'type' => AgendaItemType::Informational,
    ]);

    $historicalRep = User::factory()->create(['last_action' => now()->subDays(45)]);
    $duty = Duty::factory()->for($council)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
    // Held only during 2025–2026, vacant in 2026–2027.
    $historicalRep->duties()->attach($duty, ['start_date' => '2025-09-01', 'end_date' => '2026-06-30']);

    visakStatisticsData($this->coordinator, 'meetings')
        ->where('total_meetings', 2)
        ->where('meetings_by_type.0.total', 1)
        ->where('meetings_by_type.1.total', 1)
        ->where('outcomes.totals.aligned', 1)
        ->where('outcomes.totals.discussed', 1)
        ->where('timeliness.totals', ['within_week' => 1, 'late' => 1, 'total' => 2])
        ->missing('tenants');

    visakStatisticsData($this->coordinator, 'coverage')
        ->where('totals.duties_vacant', 1)
        ->missing('meetings_by_type');

    $historical = ['cadence_id' => $previous->id];
    visakStatisticsData($this->coordinator, 'coverage', $historical)
        ->where('totals.duties_vacant', 0)
        ->where('totals.representatives.total', 1)
        ->where('totals.representatives.inactive_over_30_days', 1)
        ->where('tenants.0.institutions.0.representatives.0.id', (string) $historicalRep->id)
        ->where('tenants.0.institutions.0.representatives.0.name', $historicalRep->name)
        ->whereType('tenants.0.institutions.0.activity_status', 'string');

    $workbook = visakStatisticsWorkbook(asUser($this->coordinator)->get(route('dashboard.atstovavimas.statistika.export'))->assertOk());
    $byTypeSheet = $workbook->getSheetByName('Pagal tipą')->toArray(formatData: false);
    expect(array_column($byTypeSheet, 1))->toContain('Kitos');
});

test('shared meeting statistics and the workbook omit private votes and withhold completion', function (): void {
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Statistikos SPK');
    $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-10-10 10:00:00']);
    $item = AgendaItem::factory()->for($meeting)->create([
        'type' => AgendaItemType::Voting,
        'is_private' => true,
    ]);
    Vote::factory()->for($item, 'agendaItem')->create([
        'student_vote' => 'positive',
        'decision' => 'positive',
        'student_benefit' => 'positive',
        'is_main' => true,
    ]);

    visakStatisticsData($this->coordinator, 'meetings')
        ->where('total_meetings', 1)
        ->where('meetings_by_type.0.unavailable', 1)
        ->where('meetings_by_type.0.complete', 0)
        ->where('meetings_by_type.0.no_items', 0)
        ->where('outcomes.totals.aligned', 0);

    $workbook = visakStatisticsWorkbook(asUser($this->coordinator)->get(route('dashboard.atstovavimas.statistika.export'))->assertOk());
    expect($workbook->getSheet(3)->getCell('B2')->getValue())->toBe(0);
});

test('meeting statistics count a templated meeting as complete only with saved answers and confirmation', function (): void {
    app()->instance(StaffEvaluationTemplate::class, new class extends StaffEvaluationTemplate
    {
        public function alwaysPrivate(): bool
        {
            return false;
        }
    });
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Statistikos SPK');
    $complete = ['full_name' => 'Vardenis Pavardenis', 'position' => 'professor', 'procedure' => 'competition'];

    foreach ([[$complete, now()], [$complete, null], [array_diff_key($complete, ['full_name' => true]), now()]] as [$data, $confirmedAt]) {
        $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-10-10 10:00:00']);
        AgendaItem::factory()->for($meeting)->informational()->create([
            'template' => AgendaItemTemplate::StaffEvaluation,
            'template_data' => $data,
            'confirmed_at' => $confirmedAt,
            'is_private' => false,
        ]);
    }

    visakStatisticsData($this->coordinator, 'meetings')
        ->where('total_meetings', 3)
        ->where('meetings_by_type.0.complete', 1)
        ->where('meetings_by_type.0.incomplete', 2);
});

test('statistics datasets require authentication and a known group', function (): void {
    $route = 'api.v1.admin.visak.statistics';
    $this->getJson(route($route, ['group' => 'coverage']))->assertUnauthorized();
    asUser($this->coordinator)->getJson(route($route, ['group' => 'overview']))->assertNotFound();
    asUser($this->coordinator)->getJson(route($route, ['group' => 'unknown']))->assertNotFound();
});

test('coverage skips detailed meeting queries and refreshes after a meeting changes', function (): void {
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Statistikos SPK');
    $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-10-10 10:00:00']);
    AgendaItem::factory()->for($meeting)->create(['type' => AgendaItemType::Informational]);

    DB::enableQueryLog();
    try {
        visakStatisticsData($this->coordinator, 'coverage')->where('totals.meetings_count', 1);
        $queries = implode("\n", array_column(DB::getQueryLog(), 'query'));
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    expect($queries)->not->toContain('agenda_items', 'institution_activity_requests');

    Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-10-11 10:00:00']);
    visakStatisticsData($this->coordinator, 'coverage')->where('totals.meetings_count', 2);
});

test('records reconcile distinct joint meetings with the meeting totals and withhold private outcomes', function (): void {
    $foreign = visakStatisticsInstitution(Tenant::factory()->create(), $this->committee, 'Foreign committee');
    $committee = visakStatisticsInstitution($this->tenant, $this->committee, 'Shared committee');
    $council = visakStatisticsInstitution($this->tenant, $this->council, 'Shared council');
    $later = Meeting::factory()->hasAttached($council)->create(['start_time' => '2026-10-12 10:00:00', 'type' => null]);
    $joint = Meeting::factory()->hasAttached($foreign)->hasAttached($committee)->hasAttached($council)
        ->create(['start_time' => '2026-10-10 10:00:00', 'type' => MeetingType::InPerson]);
    $public = AgendaItem::factory()->for($joint)->create(['type' => AgendaItemType::Voting, 'is_private' => false]);
    $private = AgendaItem::factory()->for($joint)->create(['type' => AgendaItemType::Voting, 'is_private' => true]);
    foreach ([$public, $private] as $item) {
        Vote::factory()->for($item, 'agendaItem')->create([
            'student_vote' => 'positive', 'decision' => 'positive', 'student_benefit' => 'positive',
        ]);
    }
    AgendaItem::factory()->for($joint)->create(['type' => AgendaItemType::Informational, 'is_private' => false]);

    $route = 'api.v1.admin.visak.statistics';
    $records = asUser($this->coordinator)->getJson(route($route, ['group' => 'records']))->assertOk()
        ->assertJsonCount(2, 'data.meetings')
        ->assertJsonPath('data.meetings.0.id', $joint->id)
        ->assertJsonPath('data.meetings.0.date', '2026-10-10')
        ->assertJsonPath('data.meetings.0.format', 'in_person')
        ->assertJsonPath('data.meetings.0.filled', null)
        ->assertJsonPath('data.meetings.0.votes.aligned', 1)
        ->assertJsonPath('data.meetings.0.discussed', 1)
        ->assertJsonPath('data.meetings.1.id', $later->id)
        ->assertJsonPath('data.meetings.1.filled', false)
        ->json('data.meetings');

    expect(array_is_list($records[0]['institution_ids']))->toBeTrue()
        ->and($records[0]['institution_ids'])->toEqualCanonicalizing([$committee->id, $council->id]);
    $analytics = asUser($this->coordinator)->getJson(route($route, ['group' => 'meetings']))->assertOk()->json('data');
    foreach ($records[0]['votes'] as $bucket => $count) {
        expect($count + $records[1]['votes'][$bucket])->toBe($analytics['outcomes']['totals'][$bucket]);
    }
    expect(array_sum(array_column($records, 'discussed')))->toBe($analytics['outcomes']['totals']['discussed']);
    foreach ($analytics['format_totals'] as $format => $total) {
        expect(array_keys(array_column($records, 'format'), $format === 'unset' ? null : $format, true))->toHaveCount($total);
    }

    asUser($this->coordinator)->getJson(route($route, ['group' => 'records', 'type_ids' => [$this->committee->id]]))
        ->assertOk()->assertJsonCount(1, 'data.meetings')
        ->assertJsonPath('data.meetings.0.institution_ids', [$committee->id]);
    asUser($this->coordinator)->getJson(route($route, ['group' => 'records', 'tenant_ids' => [$foreign->tenant_id]]))
        ->assertForbidden();
});

test('records suppress meeting links when the reader can see institutions but lacks meeting view permission', function (): void {
    $reader = User::factory()->create();
    $reader->givePermissionTo('institutions.read.*');
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Records committee');
    $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-10-10 10:00:00']);
    AgendaItem::factory()->for($meeting)->create(['type' => AgendaItemType::Informational, 'is_private' => false]);

    asUser($reader)->getJson(route('api.v1.admin.visak.statistics', ['group' => 'records', 'tenant_ids' => [$this->tenant->id]]))
        ->assertOk()
        ->assertJsonPath('data.meetings', [[
            'id' => null,
            'date' => '2026-10-10',
            'format' => null,
            'institution_ids' => [$institution->id],
            'filled' => true,
            'votes' => ['aligned' => 0, 'mixed' => 0, 'neutral' => 0, 'misaligned' => 0, 'unknown' => 0],
            'discussed' => 1,
        ]])
        ->assertDontSee($meeting->id);
});

test('the records query count stays constant as meetings are added', function (): void {
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Records committee');
    $createMeetings = fn (int $count) => Meeting::factory()->count($count)->hasAttached($institution)
        ->create(['start_time' => '2026-10-10 10:00:00']);
    $createMeetings(1);
    $url = route('api.v1.admin.visak.statistics', ['group' => 'records']);

    $queryCount = function (int $count) use ($url): int {
        asUser($this->coordinator)->getJson($url)->assertOk();
        DB::enableQueryLog();
        try {
            asUser($this->coordinator)->getJson($url)->assertOk()->assertJsonCount($count, 'data.meetings');

            return count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    };

    $oneMeeting = $queryCount(1);
    $createMeetings(6);

    expect($queryCount(7))->toBe($oneMeeting);
});

function visakTemplatedItem(Institution $institution, array $data, string $decision, string $studentVote, string $template = 'staff_evaluation'): AgendaItem
{
    $item = AgendaItem::factory()->for(Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-10-10 10:00:00']))->create([
        'type' => AgendaItemType::Voting,
        'template' => $template,
        'template_data' => $data + ($template === 'staff_evaluation' ? ['full_name' => 'Žydrūnė Šimkūnaitė', 'student_grounds' => 'Privatūs argumentai'] : []),
    ]);
    Vote::factory()->for($item)->create(['is_main' => true, 'is_consensus' => false, 'decision' => $decision, 'student_vote' => $studentVote]);

    return $item;
}

test('ordinary items are not counted beside a template that covers only some of them', function (): void {
    $this->committee->update(['extra_attributes' => ['agenda_templates' => ['student_request']]]);
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Komitetas');
    $item = visakTemplatedItem($institution, ['category' => 'course_credit', 'subject' => 'Fizika'], 'positive', 'positive', 'student_request');
    AgendaItem::factory()->for($item->meeting)->create(['type' => AgendaItemType::Voting]);

    asUser($this->coordinator)
        ->getJson(route('api.v1.admin.visak.statistics', ['group' => 'templates', 'type_ids' => [$this->committee->id]]))
        ->assertOk()
        ->assertJsonPath('data.templates.0.dimensions.*.key', ['category'])
        ->assertJsonPath('data.templates.0.items.0.values', ['category' => 'course_credit'])
        ->assertJsonPath('data.templates.0.plain', null);
});

test('template statistics appear for a picked type that offers a template', function (): void {
    $this->committee->update(['extra_attributes' => ['agenda_templates' => ['staff_evaluation']]]);
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Komisija');
    $other = visakStatisticsInstitution($this->tenant, $this->council, 'Taryba');
    $item = visakTemplatedItem($institution, ['position' => 'professor', 'procedure' => 'attestation'], 'negative', 'positive');
    visakTemplatedItem($other, ['position' => 'assistant', 'procedure' => 'attestation'], 'positive', 'positive');
    AgendaItem::factory()->for($item->meeting)->create(['type' => AgendaItemType::Voting]);
    AgendaItem::factory()->for($item->meeting)->informational()->create();

    $templates = fn (array $types): TestResponse => asUser($this->coordinator)
        ->getJson(route('api.v1.admin.visak.statistics', ['group' => 'templates', 'type_ids' => $types]))->assertOk();

    $templates([])->assertJsonPath('data.templates', []);
    $templates([$this->council->id])->assertJsonPath('data.templates', []);
    $templates([$this->committee->id])
        ->assertJsonCount(1, 'data.templates')
        ->assertJsonPath('data.templates.0.key', 'staff_evaluation')
        ->assertJsonPath('data.templates.0.dimensions.*.key', ['position', 'procedure'])
        ->assertJsonPath('data.templates.0.plain', 1)
        ->assertJsonPath('data.templates.0.items', [[
            'title' => $item->title,
            'url' => route('agendaItems.show', $item),
            'date' => '2026-10-10',
            'institution' => 'Komisija',
            'tenant_id' => $this->tenant->id,
            'values' => ['position' => 'professor', 'procedure' => 'attestation'],
            'decision' => 'negative',
            'student_vote' => 'positive',
            'passed' => null,
        ]])
        ->assertDontSee('Privatūs argumentai');
});

test('template statistics leave out items the reader may not open', function (): void {
    $this->committee->update(['extra_attributes' => ['agenda_templates' => ['staff_evaluation']]]);
    $reader = User::factory()->create();
    $reader->givePermissionTo('institutions.read.*');
    visakTemplatedItem(visakStatisticsInstitution($this->tenant, $this->committee, 'Komisija'), ['position' => 'professor', 'procedure' => 'attestation'], 'negative', 'positive');

    asUser($reader)->getJson(route('api.v1.admin.visak.statistics', ['group' => 'templates', 'tenant_ids' => [$this->tenant->id], 'type_ids' => [$this->committee->id]]))
        ->assertOk()
        ->assertJsonCount(1, 'data.templates')
        ->assertJsonPath('data.templates.0.items', [])
        ->assertDontSee('Šimkūnaitė');
});

test('template statistics tell which items wait at another body and keep their query count', function (): void {
    $this->committee->update(['extra_attributes' => ['agenda_templates' => ['staff_evaluation']]]);
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Komisija');
    InstitutionLink::factory()->create([
        'source_institution_id' => Institution::factory()->for($this->tenant)->create()->id,
        'target_institution_id' => $institution->id,
        'passes' => ['staff_evaluation' => ['position' => ['professor']]],
    ]);
    $url = route('api.v1.admin.visak.statistics', ['group' => 'templates', 'type_ids' => [$this->committee->id]]);
    $add = fn (string $position): bool => visakTemplatedItem($institution, ['position' => $position, 'procedure' => 'attestation'], 'positive', 'positive')->refresh()->update(['confirmed_at' => now()]);
    $queries = function () use ($url): int {
        asUser($this->coordinator)->getJson($url)->assertOk();
        DB::enableQueryLog();
        asUser($this->coordinator)->getJson($url)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();
        DB::flushQueryLog();

        return $count;
    };

    $add('professor');
    $before = $queries();
    $add('assistant');
    $add('professor');

    expect($queries())->toBe($before);
    $passed = collect(asUser($this->coordinator)->getJson($url)->json('data.templates.0.items'))->mapToGroups(fn (array $item): array => [$item['values']['position'] => $item['passed']]);
    expect($passed->toArray())->toEqualCanonicalizing(['professor' => ['waiting', 'waiting'], 'assistant' => [null]]);
});

test('records normalise the period to Vilnius days and cut it off at today', function (): void {
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Records committee');
    foreach (['2026-10-19', '2026-10-20', '2026-10-21'] as $date) {
        Meeting::factory()->hasAttached($institution)->create(['start_time' => $date.' 10:00:00']);
    }

    $records = GetTenantMeetingStatistics::records(
        $this->coordinator,
        [$this->tenant->id],
        CarbonImmutable::parse('2026-10-19 21:00:00', 'UTC'),
        CarbonImmutable::parse('2026-10-22 00:00:00', 'UTC'),
        [],
    );

    expect(array_column($records, 'date'))->toBe(['2026-10-20']);
});

test('comparison pools rates across padaliniai and returns only rounded averages to a unit coordinator', function (): void {
    $foreignTenants = Tenant::factory()->count(4)->create();
    $tenants = $foreignTenants->prepend($this->tenant);
    foreach ($tenants as $index => $unit) {
        $institution = visakStatisticsInstitution($unit, $this->council, "Comparison council {$index}");
        $meeting = Meeting::factory()->hasAttached($institution)->create([
            'start_time' => '2026-10-01 10:00:00',
            'created_at' => $index === 4 ? '2026-10-15 10:00:00' : '2026-10-02 10:00:00',
        ]);
        $item = AgendaItem::factory()->for($meeting)->create(['type' => AgendaItemType::Voting, 'is_private' => false]);
        if ($index !== 4) {
            Vote::factory()->for($item, 'agendaItem')->create([
                'student_vote' => 'positive', 'decision' => 'positive', 'student_benefit' => 'positive',
            ]);
        }
        $duty = Duty::factory()->for($institution)->create();
        grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
        $holder = User::factory()->create(['last_action' => $index === 4 ? null : now()->subDay()]);
        $holder->duties()->attach($duty, ['start_date' => '2026-09-01']);
    }
    $vacantCouncil = visakStatisticsInstitution($tenants->last(), $this->council, 'Foreign council without a meeting');
    grantPurpose(Duty::factory()->for($vacantCouncil)->create(), ResponsibilityPurpose::StudentRepresentation);
    visakStatisticsInstitution($tenants->last(), $this->council, 'Second foreign council without a meeting');
    visakStatisticsInstitution($tenants->last(), $this->committee, 'Foreign committee outside the filter');
    $central = Tenant::query()->where('type', TenantType::Pagrindinis->value)->firstOrFail();
    visakStatisticsInstitution($central, $this->council, 'Central council outside the pool');

    $url = route('api.v1.admin.visak.statistics', ['group' => 'comparison', 'type_ids' => [$this->council->id]]);
    $unitRates = ['met' => 100, 'aligned' => 100, 'timely' => 100, 'filled' => 100, 'active' => 100];
    $pooled = ['met' => 71, 'aligned' => 80, 'timely' => 80, 'filled' => 83, 'active' => 80];
    $averages = ['units' => Tenant::query()->where('type', TenantType::Padalinys->value)->count(), 'rates' => $pooled];
    $response = asUser($this->coordinator)->getJson($url)->assertOk()->assertExactJson([
        'success' => true,
        'data' => [
            'period' => ['cadence_id' => $this->cadence->id, 'label' => '2026–2027', 'from' => '2026-07-01', 'to' => '2026-10-20'],
            'rates' => $unitRates,
            'averages' => $averages,
            'previous' => null,
        ],
    ]);
    foreach ($tenants->slice(1) as $foreign) {
        $response->assertDontSee($foreign->shortname)->assertDontSeeHtml('"tenant_id":'.$foreign->id);
    }
    $response->assertDontSee('Comparison council')->assertDontSee('Foreign council');

    $centralCoordinator = makeTenantUserWithRole(ResponsibilitySeeder::CENTRAL_REP_VIEWER, $this->tenant);
    asUser($centralCoordinator)->getJson($url)->assertOk()->assertJsonPath('data.averages', $averages);
});

test('comparison applies the minimum contributor count separately for every pooled rate', function (): void {
    $units = Tenant::factory()->count(4)->create()->prepend($this->tenant);
    foreach ($units as $index => $unit) {
        $institution = visakStatisticsInstitution($unit, $this->committee, "Comparison committee {$index}");
        if ($index !== 4) {
            Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-10-01 10:00:00']);
        }
    }

    visakStatisticsData($this->coordinator, 'comparison', ['type_ids' => [$this->committee->id]])
        ->where('averages.rates', ['met' => 80, 'aligned' => null, 'timely' => null, 'filled' => null, 'active' => null]);
});

test('comparison only publishes averages for offered periods and type selections', function (): void {
    $this->travelTo('2027-04-15 12:00:00');
    $thirdType = InstitutionType::factory()->for($this->root, 'parent')->create();
    foreach (Tenant::factory()->count(4)->create()->prepend($this->tenant) as $unit) {
        $institution = visakStatisticsInstitution($unit, $this->committee, 'Comparison committee');
        foreach (['2026-10-01', '2027-03-01'] as $date) {
            Meeting::factory()->hasAttached($institution)->create([
                'start_time' => $date.' 10:00:00', 'created_at' => $date.' 11:00:00',
            ]);
        }
    }
    visakStatisticsInstitution($this->tenant, $this->root, 'Institution without a filter type');

    $query = ['cadence_id' => $this->cadence->id];
    $published = ['met' => 83, 'aligned' => null, 'timely' => 100, 'filled' => null, 'active' => null];
    $withheld = ['met' => null, 'aligned' => null, 'timely' => null, 'filled' => null, 'active' => null];

    foreach ([
        [],
        ['from' => '2026-07-01', 'to' => '2027-01-31'],
        ['from' => '2027-02-01', 'to' => '2027-06-30'],
        ['type_ids' => [$this->council->id, $this->committee->id, $thirdType->id]],
    ] as $selection) {
        visakStatisticsData($this->coordinator, 'comparison', $query + $selection)->where('averages.rates', $published);
    }

    foreach ([
        ['from' => '2026-07-02', 'to' => '2027-04-15'],
        ['type_ids' => [$this->committee->id, $this->council->id]],
    ] as $selection) {
        visakStatisticsData($this->coordinator, 'comparison', $query + $selection)
            ->where('averages.rates', $withheld)
            ->where('averages.units', Tenant::query()->where('type', TenantType::Padalinys->value)->count());
    }

    $this->cadence->delete();
    visakStatisticsData($this->coordinator, 'comparison')->where('averages.rates', $withheld);
});

test('comparison withholds the pooled rate when one unit contributes more than half of its denominator', function (): void {
    foreach (Tenant::factory()->count(4)->create()->prepend($this->tenant) as $unit) {
        $institution = visakStatisticsInstitution($unit, $this->committee, 'Comparison committee');
        Meeting::factory()->hasAttached($institution)->create([
            'start_time' => '2026-10-01 10:00:00', 'created_at' => '2026-10-02 10:00:00',
        ]);
    }

    for ($index = 0; $index < 3; $index++) {
        visakStatisticsInstitution($this->tenant, $this->committee, 'Committee without a meeting');
    }

    visakStatisticsData($this->coordinator, 'comparison')
        ->where('averages.rates.met', 63)->where('averages.rates.timely', 100);

    visakStatisticsInstitution($this->tenant, $this->committee, 'Another committee without a meeting');

    visakStatisticsData($this->coordinator, 'comparison')
        ->where('averages.rates.met', null)->where('averages.rates.timely', 100);
});

test('previous term comparison shifts both selected boundaries and uses staffing on the shifted end date', function (): void {
    Cadence::factory()->forYear(2025)->create();
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Selected committee');
    $other = Tenant::factory()->create();
    $foreign = visakStatisticsInstitution($other, $this->committee, 'Foreign committee');
    foreach (['2025-09-30', '2025-10-01', '2025-10-20', '2025-10-21'] as $date) {
        $meeting = Meeting::factory()->hasAttached($institution)->create([
            'start_time' => $date.' 10:00:00',
            'created_at' => $date.' 11:00:00',
        ]);
        $item = AgendaItem::factory()->for($meeting)->create(['type' => AgendaItemType::Voting, 'is_private' => false]);
        if ($date === '2025-10-01') {
            Vote::factory()->for($item, 'agendaItem')->create([
                'student_vote' => 'positive', 'decision' => 'positive', 'student_benefit' => 'positive',
            ]);
        }
    }
    Meeting::factory()->hasAttached($foreign)->create(['start_time' => '2025-10-10 10:00:00']);
    $duty = Duty::factory()->for($institution)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
    $holder = User::factory()->create();
    $holder->duties()->attach($duty, ['start_date' => '2025-10-01', 'end_date' => '2025-10-20']);
    $actor = makeTenantUserWithRole(ResponsibilitySeeder::CENTRAL_REP_VIEWER, $this->tenant);

    visakStatisticsData($actor, 'comparison', ['tenant_ids' => [$this->tenant->id], 'from' => '2026-10-01'])
        ->where('previous', [
            'label' => '2025–2026',
            'rates' => ['met' => 100, 'aligned' => 50, 'timely' => 100, 'filled' => 100],
            'meetings_count' => 2,
            'units' => [['tenant_id' => $this->tenant->id, 'aligned' => 50, 'votes' => 2]],
        ]);
});

test('a future cadence has no previous comparison before its start', function (): void {
    $future = Cadence::factory()->forYear(2027)->create();

    visakStatisticsData($this->coordinator, 'comparison', ['cadence_id' => $future->id])->where('previous', null);
});

test('previous spring runs through the previous cadence end when the current spring ends earlier', function (): void {
    $this->travelTo('2027-07-01 12:00:00');
    $this->cadence->update(['end_date' => '2027-06-15']);
    Cadence::factory()->forYear(2025)->create();
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Selected committee');
    foreach (['2026-01-31', '2026-06-30', '2026-07-01'] as $date) {
        Meeting::factory()->hasAttached($institution)->create(['start_time' => $date.' 10:00:00']);
    }

    visakStatisticsData($this->coordinator, 'comparison', [
        'cadence_id' => $this->cadence->id, 'from' => '2027-02-01', 'to' => '2027-06-15',
    ])->where('previous.meetings_count', 1);
});

test('previous comparison is null when the shifted start exceeds the previous cadence end', function (): void {
    $this->travelTo('2027-04-15 12:00:00');
    Cadence::factory()->forYear(2025)->create(['end_date' => '2026-01-31']);

    visakStatisticsData($this->coordinator, 'comparison', [
        'cadence_id' => $this->cadence->id, 'from' => '2027-02-01',
    ])->where('previous', null);
});
