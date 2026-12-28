<?php

use App\Enums\AgendaItemTemplate;
use App\Enums\ResponsibilityPurpose;
use App\Enums\TenantType;
use App\Models\AgendaItemHandoff;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionLink;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    [$originTenant, $receiverTenant] = Tenant::query()->where('type', TenantType::Padalinys)->orderBy('id')->take(2)->get()->all();
    $this->origin = Institution::factory()->for($originTenant)->create();
    $this->receiver = Institution::factory()->for($receiverTenant)->create();
    InstitutionLink::factory()->create([
        'source_institution_id' => $this->receiver->id,
        'target_institution_id' => $this->origin->id,
        'passes' => ['staff_evaluation' => ['position' => ['professor']]],
    ]);

    $duty = Duty::factory()->for($this->receiver)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
    $this->colleague = User::factory()->create();
    $this->colleague->duties()->attach($duty, ['start_date' => now()->subWeek()]);

    $this->item = AgendaItem::factory()->for(Meeting::factory()->hasAttached($this->origin)->create(['start_time' => now()->subDay()]))->create([
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => [
            'full_name' => 'Žydrūnė Šimkūnaitė', 'position' => 'professor', 'procedure' => 'attestation',
            'student_opinion' => 'Aiškios paskaitos', 'evaluation_form_notes' => 'Vidinės pastabos', 'other_members_arguments' => 'Nario žodžiai',
        ],
    ]);
    Vote::factory()->for($this->item)->create(['is_main' => true, 'decision' => 'positive', 'student_vote' => 'positive']);
    $this->item->refresh()->forceFill(['confirmed_at' => now()])->saveQuietly();
    $this->page = route('institutions.pendingAgendaItems.show', [$this->receiver, $this->item]);
});

test('the receiving body sees the result, the students’ vote and their own words, nothing else', function (): void {
    $response = asUser($this->colleague)->get($this->page)->assertOk()->assertInertia(fn ($page) => $page
        ->component('Admin/Representation/ShowPendingAgendaItem')
        ->where('item.status', 'waiting')
        ->where('item.from.decision', 'positive')
        ->where('item.from.student_vote', 'positive')
        ->has('item.from.student_position', 1)
        ->where('item.from.student_position.0.value', 'Aiškios paskaitos')
        ->where('item.template_data', ['full_name' => 'Žydrūnė Šimkūnaitė', 'position' => 'professor', 'procedure' => 'attestation'])
        ->where('upcomingMeeting', null));

    expect(json_encode($response->inertiaProps(), JSON_UNESCAPED_UNICODE))->not->toContain('Vidinės pastabos')->not->toContain('Nario žodžiai');
});

test('an outsider, another institution and an item never passed on get nothing', function (): void {
    asUser(User::factory()->create())->get($this->page)->assertForbidden();

    $other = AgendaItem::factory()->for(Meeting::factory()->hasAttached($this->origin)->create())->create();
    asUser($this->colleague)->get(route('institutions.pendingAgendaItems.show', [$this->receiver, $other]))->assertNotFound();
    asUser($this->colleague)->get(route('institutions.pendingAgendaItems.show', [$this->origin, $this->item]))->assertForbidden();
});

test('taking the confirmation back hides the name and the result but keeps the page', function (): void {
    $handoff = AgendaItemHandoff::factory()->for($this->item, 'originItem')->for($this->receiver)->create(['notified_at' => now()]);
    $this->item->forceFill(['confirmed_at' => null])->saveQuietly();

    $response = asUser($this->colleague)->get($this->page)->assertInertia(fn ($page) => $page
        ->where('item.status', 'revising')
        ->where('item.from.decision', null)
        ->where('item.from.student_vote', null)
        ->where('item.from.student_position', [])
        ->where('item.from.thread.id', $handoff->id));

    expect(json_encode($response->inertiaProps('item'), JSON_UNESCAPED_UNICODE))->not->toContain('Šimkūnaitė');
});

test('a dismissed item can still be opened, and a listed one leads to its meeting’s item', function (): void {
    $handoff = AgendaItemHandoff::factory()->for($this->item, 'originItem')->for($this->receiver)->create(['dismissed_at' => now()]);
    asUser($this->colleague)->get($this->page)->assertInertia(fn ($page) => $page->where('item.status', 'dismissed'));

    $listed = AgendaItem::factory()->for(Meeting::factory()->hasAttached($this->receiver)->create())->create();
    $handoff->update(['dismissed_at' => null, 'agenda_item_id' => $listed->id]);
    asUser($this->colleague)->get($this->page)->assertRedirect(route('agendaItems.show', $listed));
});

test('an item whose meeting was deleted has no page', function (): void {
    AgendaItemHandoff::factory()->for($this->item, 'originItem')->for($this->receiver)->create(['notified_at' => now()]);
    $this->item->meeting->delete();

    asUser($this->colleague)->get($this->page)->assertNotFound();
});

test('the next meeting is offered as the place for it', function (): void {
    $next = Meeting::factory()->hasAttached($this->receiver)->create(['start_time' => now()->addWeek()]);

    asUser($this->colleague)->get($this->page)->assertInertia(fn ($page) => $page->where('upcomingMeeting.id', $next->id));
});
