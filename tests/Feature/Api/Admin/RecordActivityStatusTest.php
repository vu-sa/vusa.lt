<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionLink;
use App\Models\InstitutionStatusSnapshot;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Services\AtstovavimasDashboardService;
use App\Services\InstitutionRelationService;
use App\Services\Institutions\InstitutionQueries;
use App\Services\InstitutionStatusSnapshotService;
use App\Services\RepStatisticsScope;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo('2026-10-25 12:00:00');
    $this->tenant = Tenant::query()->representational()->firstOrFail();
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->actor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
});

test('archiving an institution preserves its attributes and type assignments', function (): void {
    $type = InstitutionType::factory()->create();
    $this->institution->types()->attach($type);
    $name = $this->institution->getTranslations('name');
    $duty = Duty::factory()->for($this->institution)->create();
    $term = Dutiable::factory()->forDuty($duty)->active()->create(['start_date' => '2026-01-01']);

    asUser($this->actor)->getJson(route('api.v1.admin.institutions.status', $this->institution))
        ->assertOk()->assertJsonPath('data.archive.endingCount', 1);
    asUser($this->actor)->patch(route('institutions.archive', $this->institution), ['name' => 'ignored'])
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($this->institution->fresh()->getTranslations('name'))->toBe($name)
        ->and($this->institution->types()->pluck('institution_types.id')->all())->toBe([$type->id])
        ->and($term->fresh()->end_date->toDateString())->toBe('2026-10-24')
        ->and($duty->fresh()->archived_at)->toBeNull();

    asUser($this->actor)->patch(route('institutions.unarchive', $this->institution))->assertRedirect();
    expect($this->institution->fresh()->isArchived())->toBeFalse()
        ->and($term->fresh()->end_date->toDateString())->toBe('2026-10-24');
});

test('archiving an institution rejects same-day and future assignments atomically', function (string $start): void {
    $duty = Duty::factory()->for($this->institution)->create();
    $term = Dutiable::factory()->forDuty($duty)->active()->create(['start_date' => $start]);

    asUser($this->actor)->patch(route('institutions.archive', $this->institution))
        ->assertSessionHasErrors('archived_at');
    expect($this->institution->fresh()->isArchived())->toBeFalse()->and($term->fresh()->end_date)->toBeNull();
})->with(['2026-10-25', '2026-11-01']);

test('archiving authorizes the owning record', function (string $entity): void {
    $record = $entity === 'institutions' ? $this->institution : Duty::factory()->for($this->institution)->create();
    $url = route("{$entity}.archive", $record);
    $otherActor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, Tenant::factory()->create());

    asUser($otherActor)->patch($url)->assertForbidden();
    expect($record->fresh()->isArchived())->toBeFalse();
})->with(['institutions', 'duties']);

test('archiving a duty preserves its relations and rejects an occupied one', function (): void {
    $duty = Duty::factory()->for($this->institution)->create(['email' => 'seat@example.com']);
    $target = Duty::factory()->for($this->institution)->create();
    $duty->exOfficioTargetDuties()->attach($target);
    $url = route('duties.archive', $duty);

    asUser($this->actor)->patch($url)->assertRedirect()->assertSessionHasNoErrors();
    expect($duty->fresh()->isArchived())->toBeTrue()
        ->and($duty->fresh()->email)->toBe('seat@example.com')
        ->and($duty->exOfficioTargetDuties()->pluck('duties.id')->all())->toBe([$target->id]);
    asUser($this->actor)->patch(route('duties.unarchive', $duty))->assertRedirect();
    Dutiable::factory()->forDuty($duty)->active()->create(['start_date' => '2026-01-01']);
    asUser($this->actor)->patch($url)->assertSessionHasErrors('archived_at');
    expect($duty->fresh()->isArchived())->toBeFalse();
});

test('inactive institutions are excluded from query and in-memory statistics and timeline loaders', function (): void {
    $inactive = Institution::factory()->for($this->tenant)->archived()->create();
    $ids = collect([$this->institution->id, $inactive->id]);
    expect(RepStatisticsScope::institutions([$this->tenant->id])->pluck('institutions.id'))->toContain($this->institution->id)->not->toContain($inactive->id)
        ->and(RepStatisticsScope::counts($this->institution))->toBeTrue()
        ->and(RepStatisticsScope::counts($inactive))->toBeFalse()
        ->and(InstitutionQueries::getTimelineInstitutions($ids)->modelKeys())->toBe([$this->institution->id]);

    $access = app(AtstovavimasDashboardService::class)->ganttInstitutionAccess(makeAdminUser(), [$this->tenant->id]);
    expect($access->keys())->toContain($this->institution->id)->not->toContain($inactive->id);
    $inactive->forceFill(['archived_at' => null])->save();
    expect(RepStatisticsScope::counts($inactive->fresh()))->toBeTrue()
        ->and(InstitutionQueries::getTimelineInstitutions($ids)->modelKeys())->toContain($inactive->id);
});

test('current statistics exclude meetings belonging only to inactive institutions', function (): void {
    $inactive = Institution::factory()->for($this->tenant)->archived()->create();
    $meeting = Meeting::factory()->create(['start_time' => '2026-10-20 10:00:00']);
    $meeting->institutions()->attach($inactive);
    $countedMeetings = fn () => Meeting::query()->whereHas('institutions', fn ($query) => $query->whereIn('institutions.id', RepStatisticsScope::institutions()->select('institutions.id')))->pluck('id');
    expect($countedMeetings())->not->toContain($meeting->id);
    $meeting->institutions()->attach($this->institution);
    expect($countedMeetings())->toContain($meeting->id);
});

test('closed historical snapshots survive deactivation while current statistics change', function (): void {
    $service = app(InstitutionStatusSnapshotService::class);
    $service->capture(today()->subDay(), today()->subDay(), reconstructed: false);
    $snapshot = InstitutionStatusSnapshot::query()->where('tenant_id', $this->tenant->id)->whereDate('taken_on', today()->subDay())->sole();
    $before = $snapshot->getAttributes();
    $this->institution->forceFill(['archived_at' => now()])->save();
    $service->capture(today()->subDay(), today()->subDay(), reconstructed: false);
    expect($snapshot->fresh()->getAttributes())->toEqual($before)
        ->and(RepStatisticsScope::counts($this->institution->fresh()))->toBeFalse();
});

test('related inactive institutions remain tagged in admin but never enter the Gantt', function (): void {
    $inactive = Institution::factory()->for($this->tenant)->archived()->create();
    InstitutionLink::factory()->create(['source_institution_id' => $this->institution->id, 'target_institution_id' => $inactive->id]);
    $relations = app(InstitutionRelationService::class);
    expect(collect($relations->summaryFor($this->institution))->firstWhere('id', $inactive->id))
        ->toMatchArray(['is_active' => false])
        ->and($relations->forMultiple(new Collection([$this->institution]))->modelKeys())->toContain($inactive->id)
        ->and($relations->forMultiple(new Collection([$this->institution]), activeOnly: true))->toBeEmpty()
        ->and($relations->linksOf($this->institution)[0]['other']['is_active'])->toBeFalse();
});

test('search payloads carry institution activity independently of duty and meeting statuses', function (): void {
    $inactive = Institution::factory()->for($this->tenant)->archived()->create();
    $duty = Duty::factory()->for($inactive)->create();
    $meeting = Meeting::factory()->create();
    $meeting->institutions()->attach($inactive);
    $item = AgendaItem::factory()->for($meeting)->create();
    expect($duty->toSearchableArray())->toMatchArray(['is_archived' => true, 'institution_is_archived' => true])
        ->and($meeting->toSearchableArray()['inactive_institution_ids'])->toBe([$inactive->id])
        ->and($item->toSearchableArray()['inactive_institution_ids'])->toBe([$inactive->id]);
    $inactive->forceFill(['archived_at' => null])->save();
    expect($duty->fresh()->toSearchableArray()['institution_is_active'])->toBeTrue()
        ->and($meeting->fresh()->toSearchableArray()['inactive_institution_ids'])->toBeEmpty();
});
