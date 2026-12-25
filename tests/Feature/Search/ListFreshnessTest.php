<?php

use App\Enums\AgendaItemType;
use App\Enums\InstitutionScope;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Typesense\Client;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    usesTypesense();

});

function indexedDocument(Institution|Meeting|AgendaItem $model): array
{
    return new Client(config('scout.typesense.client-settings'))
        ->collections[$model->searchableAs()]->documents[(string) $model->id]->retrieve();
}

function meetingWithAgendaItem(): array
{
    $institution = Institution::factory()->for(Tenant::query()->firstOrFail())->create();
    $institution->types()->attach(InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create());
    $meeting = Meeting::factory()->create();
    $meeting->institutions()->attach($institution);

    return [$meeting, AgendaItem::factory()->for($meeting)->create(['type' => AgendaItemType::Voting])];
}

test('a new member shows in the institution list straight away', function (): void {
    $institution = Institution::factory()->create(['is_active' => true]);
    $duty = Duty::factory()->for($institution)->create();

    Dutiable::factory()->forDuty($duty)->forUser(User::factory()->create(['name' => 'Fresh Member']))->create([
        'start_date' => now()->subDay(),
        'end_date' => null,
    ]);

    $document = indexedDocument($institution);

    expect($document['current_user_names'])->toContain('Fresh Member')
        ->and($document['members_total'])->toBe(1);
});

test('audited joint meeting edits refresh the institutions activity documents', function (): void {
    [$meeting] = meetingWithAgendaItem();
    $institution = Institution::factory()->for(Tenant::query()->where('type', 'padalinys')->firstOrFail())->create(['is_active' => true]);
    $institution->types()->attach(InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create());
    $institution->fresh()->searchable();
    $meeting->update(['start_time' => now()->addWeek()]);

    DB::transaction(function () use ($meeting, $institution): void {
        $meeting->attachAudited('institutions', $institution->id);

        expect(indexedDocument($institution)['activity_status'])->toBe('no_activity');
    });

    expect(indexedDocument($institution)['activity_status'])->toBe('covered_by_upcoming_meeting')
        ->and(indexedDocument($meeting)['institution_ids'])->toContain($institution->id);

    $meeting->detachAudited('institutions', $institution->id);

    expect(indexedDocument($institution)['activity_status'])->toBe('no_activity')
        ->and(indexedDocument($meeting)['institution_ids'])->not->toContain($institution->id);
});

test('saving a vote refreshes the meeting and agenda item documents', function (): void {
    [$meeting, $item] = meetingWithAgendaItem();

    asUser(makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $meeting->institutions->first()->tenant))->post(route('votes.store'), [
        'agenda_item_id' => $item->id,
        'is_main' => true,
        'student_vote' => 'positive',
        'decision' => 'positive',
        'student_benefit' => 'positive',
    ])->assertSessionHasNoErrors();

    expect(indexedDocument($meeting))
        ->outcome_aligned->toBe(1)
        ->completion_status->toBe('complete')
        ->vote_alignment_status->toBe('all_match')
        ->and(indexedDocument($item))
        ->decision->toBe('positive')
        ->main_vote_exists->toBeTrue();
});

test('the main vote of a new vote counts, not the one it replaced', function (): void {
    [$meeting, $item] = meetingWithAgendaItem();
    Vote::factory()->for($item, 'agendaItem')->create(['is_main' => true, 'student_vote' => 'positive', 'decision' => 'positive', 'student_benefit' => 'positive']);

    asUser(makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $meeting->institutions->first()->tenant))->post(route('votes.store'), [
        'agenda_item_id' => $item->id,
        'is_main' => true,
        'student_vote' => 'positive',
        'decision' => 'negative',
        'student_benefit' => 'negative',
    ])->assertSessionHasNoErrors();

    expect(indexedDocument($meeting))
        ->outcome_aligned->toBe(0)
        ->outcome_misaligned->toBe(1);
});

test('deleting a vote takes it out of the meeting outcome', function (): void {
    [$meeting, $item] = meetingWithAgendaItem();
    $vote = Vote::factory()->for($item, 'agendaItem')->create(['is_main' => true, 'student_vote' => 'positive', 'decision' => 'positive', 'student_benefit' => 'positive']);

    asUser(makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $meeting->institutions->first()->tenant))->delete(route('votes.destroy', $vote))->assertSessionHasNoErrors();

    expect(indexedDocument($meeting))
        ->outcome_aligned->toBe(0)
        ->completion_status->toBe('incomplete');
});

test('adding or removing an agenda item updates the meeting count', function (): void {
    [$meeting, $item] = meetingWithAgendaItem();
    expect(indexedDocument($meeting)['agenda_items_count'])->toBe(1);

    $second = AgendaItem::factory()->for($meeting)->create();
    expect(indexedDocument($meeting)['agenda_items_count'])->toBe(2);

    $second->delete();
    expect(indexedDocument($meeting)['agenda_items_count'])->toBe(1);
});

test('a private agenda item stays out of the indexed outcome', function (): void {
    [$meeting, $item] = meetingWithAgendaItem();
    $item->update(['is_private' => true]);

    Vote::factory()->for($item, 'agendaItem')->create(['is_main' => true, 'student_vote' => 'positive', 'decision' => 'positive', 'student_benefit' => 'positive']);

    expect(indexedDocument($meeting)['outcome_aligned'] ?? 0)->toBe(0);
});
