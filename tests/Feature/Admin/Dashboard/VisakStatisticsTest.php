<?php

use App\Enums\AgendaItemType;
use App\Enums\InstitutionScope;
use App\Enums\MeetingType;
use App\Enums\ResponsibilityPurpose;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use App\Services\AdminNavigation\AdminNavigationCatalog;
use App\Settings\AtstovavimasSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
    $this->coordinator = makeTenantUserWithRole('Studentų atstovų koordinatorius', $this->tenant);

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

test('statistics sends the filter options and defers the report', function (): void {
    $older = Cadence::factory()->forYear(2025)->create();
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Statistikos SPK');
    Cadence::factory()->forYear(2026)->for($institution)->create();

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
            ->loadDeferredProps(fn (Assert $deferred) => $deferred
                ->has('statistics', fn (Assert $statistics) => $statistics
                    ->whereAllType([
                        'period' => 'array', 'is_current_period' => 'boolean', 'types' => 'array', 'tenants' => 'array', 'totals' => 'array',
                        'meetings_by_type' => 'array', 'formats_by_tenant' => 'array', 'outcomes' => 'array',
                        'timeliness' => 'array', 'activity_requests' => 'array',
                    ])
                    ->whereAllType(['period.cadence_id' => 'string', 'period.label' => 'string', 'period.from' => 'string', 'period.to' => 'string'])
                    ->has('types', 2, fn (Assert $type) => $type
                        ->whereAllType(['id' => 'integer', 'title' => 'string', 'short_name' => 'string', 'per_body' => 'boolean'])
                        ->where('short_name', 'SPK')
                        ->where('per_body', true))
                    ->has('tenants', 1, fn (Assert $tenant) => $tenant
                        ->whereAllType([
                            'id' => 'integer', 'shortname' => 'string', 'meetings_count' => 'integer', 'cells' => 'array', 'representatives' => 'array',
                            'duties_total' => 'integer', 'duties_vacant' => 'integer', 'institutions' => 'array',
                        ])
                        ->has('cells', 1, fn (Assert $cell) => $cell->whereAllType([
                            'type_id' => 'integer', 'state' => 'string', 'meetings_count' => 'integer', 'institutions_total' => 'integer',
                            'met' => 'integer', 'declared_none' => 'integer', 'no_info' => 'integer',
                            'duties_total' => 'integer', 'duties_vacant' => 'integer',
                        ]))
                        ->whereAllType([
                            'representatives.total' => 'integer', 'representatives.active_last_30_days' => 'integer',
                            'representatives.active_last_7_days' => 'integer', 'representatives.active_8_to_30_days' => 'integer',
                            'representatives.inactive_over_30_days' => 'integer', 'representatives.never_logged_in' => 'integer',
                        ])
                        ->has('institutions', 1, fn (Assert $row) => $row->whereAllType([
                            'id' => 'string', 'name' => 'string', 'type_id' => 'integer', 'state' => 'string',
                            'activity_status' => 'string', 'meetings_count' => 'integer',
                            'active_representatives' => 'integer', 'representatives' => 'array',
                            'duties_total' => 'integer', 'duties_vacant' => 'integer',
                        ])))
                    ->has('totals', fn (Assert $totals) => $totals
                        ->whereAllType([
                            'meetings_count' => 'integer', 'joint_meetings_count' => 'integer', 'institutions_total' => 'integer', 'met' => 'integer',
                            'declared_none' => 'integer', 'no_info' => 'integer', 'duties_total' => 'integer', 'duties_vacant' => 'integer',
                        ])
                        ->whereType('representatives', 'array')
                        ->whereAllType([
                            'representatives.total' => 'integer', 'representatives.active_last_30_days' => 'integer',
                            'representatives.active_last_7_days' => 'integer', 'representatives.active_8_to_30_days' => 'integer',
                            'representatives.inactive_over_30_days' => 'integer', 'representatives.never_logged_in' => 'integer',
                        ])))
                ->etc())
            ->etc());

    asUserWithInertia($this->coordinator)->get(route('dashboard.atstovavimas.statistika', ['lang' => 'en']))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $deferred) => $deferred
                ->where('statistics.types', [
                    ['id' => $this->council->id, 'title' => 'Council', 'short_name' => null, 'per_body' => false],
                    ['id' => $this->committee->id, 'title' => 'Study committee', 'short_name' => 'SPC', 'per_body' => true],
                ])
                ->etc())
            ->etc());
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

    asUserWithInertia($this->coordinator)->get(route('dashboard.atstovavimas.statistika', [
        'from' => '2026-10-01', 'to' => '2027-12-31',
    ]))->assertInertia(fn (Assert $page) => $page
        ->where('period.from', '2026-10-01')
        ->where('period.to', '2026-10-20')
        ->loadDeferredProps(fn (Assert $deferred) => $deferred
            ->where('statistics.types', [
                ['id' => $this->committee->id, 'title' => 'SPK', 'short_name' => 'SPK', 'per_body' => true],
                ['id' => $this->council->id, 'title' => 'Taryba', 'short_name' => null, 'per_body' => false],
            ])
            ->where('statistics.tenants.0.cells', [
                ['type_id' => $this->committee->id, 'state' => 'met', 'meetings_count' => 2, 'institutions_total' => 3, 'met' => 2, 'declared_none' => 0, 'no_info' => 1, 'duties_total' => 0, 'duties_vacant' => 0],
                ['type_id' => $this->council->id, 'state' => 'declared_none', 'meetings_count' => 0, 'institutions_total' => 1, 'met' => 0, 'declared_none' => 1, 'no_info' => 0, 'duties_total' => 0, 'duties_vacant' => 0],
            ])
            ->where('statistics.tenants.0.institutions.0.type_id', $this->committee->id)
            ->where('statistics.tenants.0.institutions.0.meetings_count', 2)
            ->where('statistics.tenants.0.institutions.1.meetings_count', 1)
            ->where('statistics.tenants.0.institutions.2.state', 'no_info')
            ->where('statistics.tenants.0.institutions.3.state', 'declared_none')
            ->where('statistics.totals.meetings_count', 2)
            ->where('statistics.totals.joint_meetings_count', 1)
            ->where('statistics.totals.institutions_total', 4)
            ->etc())
        ->etc());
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
    asUserWithInertia($this->coordinator)->get(route('dashboard.atstovavimas.statistika'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $deferred) => $deferred
                ->where('statistics.totals.institutions_total', 3)
                ->where('statistics.totals.representatives.total', 3)
                ->etc())
            ->etc());

    asUserWithInertia($this->coordinator)->get(route('dashboard.atstovavimas.statistika', $query))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('typeOptions', 2)
            ->whereAllType(['selectedTypeIds.0' => 'integer'])
            ->where('selectedTypeIds', [$this->committee->id])
            ->reloadOnly(['selectedTypeIds', 'statistics'], fn (Assert $reload) => $reload
                ->where('selectedTypeIds', [$this->committee->id])
                ->where('statistics.types', [
                    ['id' => $this->committee->id, 'title' => 'SPK', 'short_name' => 'SPK', 'per_body' => true],
                ])
                ->has('statistics.tenants', 1)
                ->has('statistics.tenants.0.cells', 1)
                ->has('statistics.tenants.0.institutions', 1)
                ->whereAll([
                    'statistics.tenants.0.cells.0.type_id' => $this->committee->id,
                    'statistics.tenants.0.cells.0.meetings_count' => 1,
                    'statistics.tenants.0.institutions.0.id' => $committee->id,
                    'statistics.tenants.0.institutions.0.active_representatives' => 1,
                    'statistics.tenants.0.duties_total' => 1,
                    'statistics.tenants.0.representatives.total' => 1,
                    'statistics.totals.institutions_total' => 1,
                    'statistics.totals.meetings_count' => 1,
                    'statistics.totals.duties_total' => 1,
                    'statistics.totals.representatives.total' => 1,
                ])->etc())
            ->etc());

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
    $pageUrl = route('dashboard.atstovavimas.statistika');
    $filteredUrl = route('dashboard.atstovavimas.statistika', ['type_ids' => [999999]]);

    $unfiltered = null;
    asUserWithInertia($this->coordinator)->get($pageUrl)->assertInertia(function (Assert $page) use (&$unfiltered): void {
        $page->loadDeferredProps(function (Assert $deferred) use (&$unfiltered): void {
            $unfiltered = $deferred->toArray()['props']['statistics'];
            $deferred->has('statistics.tenants.0.institutions', 2)->etc();
        })->etc();
    });

    asUserWithInertia($this->coordinator)->get($filteredUrl)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('selectedTypeIds', [])
        ->loadDeferredProps(fn (Assert $deferred) => $deferred->where('statistics', $unfiltered)->etc())
        ->etc());
});

test('a foreign selection falls back to the actor’s visible units on the page and in the workbook', function (): void {
    $foreign = Tenant::factory()->create(['shortname' => 'B padalinys']);
    visakStatisticsInstitution($this->tenant, $this->committee, 'Vietinė institucija');
    visakStatisticsInstitution($foreign, $this->committee, 'Svetima institucija');
    $globalCoordinator = makeTenantUserWithRole('Centrinio biuro studentų atstovų koordinatorius', $this->tenant);
    $query = ['tenant_ids' => [$foreign->id]];
    $pageUrl = route('dashboard.atstovavimas.statistika', $query);
    $exportUrl = route('dashboard.atstovavimas.statistika.export', $query);

    asUserWithInertia($globalCoordinator)->get($pageUrl)->assertInertia(fn (Assert $page) => $page
        ->loadDeferredProps(fn (Assert $deferred) => $deferred
            ->where('statistics.tenants.0.id', $foreign->id)
            ->etc())
        ->etc());

    asUserWithInertia($this->coordinator)->get($pageUrl)->assertInertia(fn (Assert $page) => $page
        ->where('selectedTenantIds', [$this->tenant->id])
        ->loadDeferredProps(fn (Assert $deferred) => $deferred
            ->has('statistics.tenants', 1)
            ->where('statistics.tenants.0.id', $this->tenant->id)
            ->where('statistics.tenants.0.institutions.0.name', 'Vietinė institucija')
            ->etc())
        ->etc());

    $rows = visakStatisticsWorkbook(asUser($this->coordinator)->get($exportUrl)->assertOk())
        ->getSheetByName('Institucijos')->toArray();

    expect(array_column($rows, 2))->toBe(['Institucija', 'Vietinė institucija']);
});

test('statistics is hidden in navigation and unavailable for export without visible units', function (): void {
    $rep = makeTenantUserWithRole('Studentų atstovas', $this->tenant);

    asUserWithInertia($rep)->get(route('dashboard.atstovavimas.statistika'))->assertInertia(fn (Assert $page) => $page
        ->where('canViewStatistics', false)
        ->where('tenantOptions', [])
        ->where('selectedTenantIds', [])
        ->missing('statistics')
        ->loadDeferredProps(fn (Assert $deferred) => $deferred->where('statistics', null)->etc())
        ->etc());
    asUser($rep)->get(route('dashboard.atstovavimas.statistika.export'))->assertForbidden();

    $sectionKeys = fn (User $actor) => collect(app(AdminNavigationCatalog::class)->for($actor)['workspaces'])
        ->where('key', 'atstovavimas')->pluck('sections')->collapse()->pluck('key')->all();

    expect($sectionKeys($rep))->not->toContain('statistika')
        ->and($sectionKeys($this->coordinator))->toContain('statistika');
});

test('statistics rejects an institution cadence and reversed date filters', function (): void {
    $institution = visakStatisticsInstitution($this->tenant, $this->committee, 'Statistikos SPK');
    $override = Cadence::factory()->forYear(2026)->for($institution)->create();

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
    $inactiveDuty = Duty::factory()->for($met)->create(['is_active' => false]);
    grantPurpose($inactiveDuty, ResponsibilityPurpose::StudentRepresentation);
    Duty::factory()->for($noInfo)->create();

    $actor = makeTenantUserWithRole('Centrinio biuro studentų atstovų koordinatorius', $this->tenant);
    $query = ['tenant_ids' => [$other->id, $this->tenant->id]];

    asUserWithInertia($actor)->get(route('dashboard.atstovavimas.statistika', $query))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $deferred) => $deferred
                ->whereAll([
                    'statistics.tenants.0.institutions.0.duties_total' => 3,
                    'statistics.tenants.0.institutions.0.duties_vacant' => 0,
                    'statistics.tenants.0.institutions.1.duties_total' => 1,
                    'statistics.tenants.0.institutions.1.duties_vacant' => 1,
                    'statistics.tenants.0.cells.0.duties_total' => 3,
                    'statistics.tenants.0.cells.0.duties_vacant' => 0,
                    'statistics.tenants.0.cells.1.duties_total' => 1,
                    'statistics.tenants.0.cells.1.duties_vacant' => 1,
                    'statistics.tenants.0.duties_total' => 4,
                    'statistics.tenants.0.duties_vacant' => 1,
                    'statistics.tenants.1.institutions.0.duties_total' => 2,
                    'statistics.tenants.1.institutions.0.duties_vacant' => 1,
                    'statistics.tenants.1.duties_total' => 2,
                    'statistics.tenants.1.duties_vacant' => 1,
                    'statistics.totals.duties_total' => 6,
                    'statistics.totals.duties_vacant' => 2,
                ])->etc())
            ->etc());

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

    asUserWithInertia($this->coordinator)->get(route('dashboard.atstovavimas.statistika'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $deferred) => $deferred
                ->where('statistics.is_current_period', true)
                ->where('statistics.totals.meetings_count', 2)
                ->where('statistics.totals.duties_vacant', 1)
                ->where('statistics.meetings_by_type.0.total', 1)
                ->where('statistics.meetings_by_type.1.total', 1)
                ->where('statistics.outcomes.totals.aligned', 1)
                ->where('statistics.outcomes.totals.discussed', 1)
                ->where('statistics.timeliness.totals', ['within_week' => 1, 'late' => 1, 'total' => 2])
                ->etc())
            ->etc());

    // In 2025–2026 the duty was filled on 2026-06-30, so duties_vacant is 0 and the rep appears on the institution.
    asUserWithInertia($this->coordinator)->get(route('dashboard.atstovavimas.statistika', ['cadence_id' => $previous->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $deferred) => $deferred
                ->where('statistics.is_current_period', false)
                ->where('statistics.totals.duties_vacant', 0)
                ->where('statistics.totals.representatives.total', 1)
                ->where('statistics.totals.representatives.inactive_over_30_days', 1)
                ->where('statistics.tenants.0.institutions.0.representatives.0.id', (string) $historicalRep->id)
                ->where('statistics.tenants.0.institutions.0.representatives.0.name', $historicalRep->name)
                ->whereType('statistics.tenants.0.institutions.0.activity_status', 'string')
                ->etc())
            ->etc());

    $workbook = visakStatisticsWorkbook(asUser($this->coordinator)->get(route('dashboard.atstovavimas.statistika.export'))->assertOk());
    $byTypeSheet = $workbook->getSheetByName('Pagal tipą')->toArray(formatData: false);
    expect(array_column($byTypeSheet, 1))->toContain('Kitos');
});
