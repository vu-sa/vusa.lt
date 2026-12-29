<?php

use App\Models\Cadence;
use App\Models\Document;
use App\Models\Duty;
use App\Models\Goal;
use App\Models\Institution;
use App\Models\InstitutionLink;
use App\Models\InstitutionSecretary;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Problem;
use App\Models\Resource;
use App\Models\Task;
use App\Models\Tenant;
use App\Services\MeetingAccessService;
use App\Support\Permissions\BaselineAccess;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Scenarios\ScenarioClock;

pest()->use(RefreshDatabase::class);

/**
 * Each line of BaselineAccess, checked for a member who holds a duty but no role at all.
 */
beforeEach(function (): void {
    $this->tenant = Tenant::query()->firstOrFail();
    $this->member = makeUser($this->tenant);
    $this->duty = $this->member->duties()->firstOrFail();
    $this->institution = $this->duty->institution;
    $this->otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
});

test('every baseline line is written out in both languages', function (): void {
    foreach (['lt', 'en'] as $locale) {
        app()->setLocale($locale);

        expect(BaselineAccess::descriptions())->toHaveKeys(BaselineAccess::RESOURCES)
            ->each->not->toStartWith('access.baseline.');
    }
});

test('sees the institution list, their own institution in full and others as their public side', function (): void {
    $other = Institution::factory()->for($this->otherTenant)->create();

    asUser($this->member)->get(route('institutions.index'))->assertOk();
    asUser($this->member)->get(route('institutions.show', $this->institution))
        ->assertInertia(fn (Assert $page) => $page->where('readOnly', false));
    asUser($this->member)->get(route('institutions.show', $other))
        ->assertInertia(fn (Assert $page) => $page->where('readOnly', true));
});

test('sees and edits their institution\'s meetings of their term, and those meetings\' agenda items after it ends', function (): void {
    $meeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => now()]);
    $item = AgendaItem::factory()->for($meeting)->create();

    asUser($this->member)->get(route('meetings.show', $meeting))
        ->assertInertia(fn (Assert $page) => $page->where('abilities.update', true));

    $this->duty->pivot->update(['end_date' => now()->addDay()]);
    $this->travel(1)->month();

    asUser($this->member)->get(route('meetings.show', $meeting))->assertOk();
    asUser($this->member)->get(route('agendaItems.show', $item))->assertOk();
});

test('reads an institution that their own institution links to, and not one that links to theirs', function (): void {
    $target = Institution::factory()->for($this->otherTenant)->create();
    $source = Institution::factory()->for($this->otherTenant)->create();
    InstitutionLink::factory()->create(['source_institution_id' => $this->institution->id, 'target_institution_id' => $target->id]);
    InstitutionLink::factory()->create(['source_institution_id' => $source->id, 'target_institution_id' => $this->institution->id]);

    expect($this->member->can('view', $target))->toBeTrue()
        ->and($this->member->can('view', $source))->toBeFalse();
});

test('a secretary sees the nominated institution in full and all its meetings and agenda items without editing rights', function (): void {
    $secretaried = Institution::factory()->for($this->otherTenant)->archived()->create();
    $cadence = Cadence::factory()->current()->create();
    InstitutionSecretary::create(['institution_id' => $secretaried->id, 'cadence_id' => $cadence->id, 'user_id' => $this->member->id]);
    $meeting = Meeting::factory()->hasAttached($secretaried)->create(['start_time' => '2021-03-01 10:00:00']);
    $item = AgendaItem::factory()->for($meeting)->create(['is_private' => true]);

    asUser($this->member)->get(route('institutions.show', $secretaried))
        ->assertInertia(fn (Assert $page) => $page->where('readOnly', false)->where('can.update', false));
    asUser($this->member)->get(route('meetings.show', $meeting))
        ->assertInertia(fn (Assert $page) => $page->where('readOnly', false)->where('abilities.update', false));
    asUser($this->member)->get(route('agendaItems.show', $item))->assertOk();

    expect($this->member->can('view', $item))->toBeTrue()
        ->and($this->member->can('update', $item))->toBeFalse();
});

test('a secretary reads the institution from nomination to the shifted end of the cadence, and later only the meetings held in it', function (): void {
    $this->travelTo('2026-05-17 23:50');
    $body = Institution::factory()->for($this->otherTenant)->archived()->create();
    $cadence = Cadence::factory()->forYear(2026)->create();
    $conference = Institution::factory()->create();
    $body->update(['cadence_institution_id' => $conference->id]);
    $conference->cadenceStarts()->create(['cadence_id' => $cadence->id, 'date' => '2026-05-18']);
    InstitutionSecretary::create(['institution_id' => $body->id, 'cadence_id' => $cadence->id, 'user_id' => $this->member->id]);
    $meetings = collect(['2026-05-17 23:00', '2026-05-18 00:00', '2027-05-17 23:59', '2027-05-18 00:00'])
        ->map(fn (string $start) => Meeting::factory()->hasAttached($body)->create(['start_time' => $start]));
    $readable = function () use ($meetings): array {
        $user = $this->member->fresh();
        $listed = app(MeetingAccessService::class)->visibleMeetings(Meeting::query(), $user, includePublic: false)->pluck('id');

        return $meetings->map(function (Meeting $meeting) use ($user, $listed): bool {
            $opens = $user->can('view', $meeting->fresh());
            expect($listed->contains($meeting->id))->toBe($opens);

            return $opens;
        })->all();
    };

    expect($this->member->can('view', $body))->toBeTrue()->and($readable())->toBe([true, true, true, true]);

    $this->travelTo('2027-05-17 23:50');
    ScenarioClock::startFreshRequest();
    expect($this->member->fresh()->can('view', $body))->toBeTrue();

    $this->travelTo('2027-05-18 00:00');
    ScenarioClock::startFreshRequest();
    expect($this->member->fresh()->can('view', $body))->toBeFalse()->and($readable())->toBe([false, true, true, false]);
});

test('agenda items follow the meeting: its members at the time edit them', function (): void {
    $meeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => now()]);
    $item = AgendaItem::factory()->for($meeting)->create();
    $strangersItem = AgendaItem::factory()->for(Meeting::factory()->create(['start_time' => now()]))->create();

    expect($this->member->can('update', $item))->toBeTrue()
        ->and($this->member->can('delete', $item))->toBeTrue()
        ->and($this->member->can('createFor', [AgendaItem::class, $meeting]))->toBeTrue()
        ->and($this->member->can('update', $strangersItem))->toBeFalse()
        ->and($this->member->can('delete', $strangersItem))->toBeFalse();
});

test('browses every padalinys\' problems and every resource', function (): void {
    $problem = Problem::factory()->create(['tenant_id' => $this->otherTenant->id]);
    $resource = Resource::factory()->for($this->otherTenant)->create();

    asUser($this->member)->get(route('problems.index'))->assertOk();
    asUser($this->member)->get(route('problems.show', $problem))->assertOk();
    asUser($this->member)->get(route('resources.index'))->assertOk();
    asUser($this->member)->get(route('resources.show', $resource))->assertOk();
});

test('browses published documents, but not the managers\' view', function (): void {
    $document = Document::factory()->pending()->create(['institution_id' => $this->institution->id]);

    asUser($this->member)->get(route('documents.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('discovery', null));

    expect($this->member->can('publish', $document))->toBeFalse();
});

test('opens their current and past duties, not other people\'s', function (): void {
    $pastDuty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
    $this->member->duties()->attach($pastDuty, ['start_date' => now()->subYears(2), 'end_date' => now()->subYear()]);
    $strangersDuty = Duty::factory()->for($this->institution)->create();

    asUser($this->member)->get(route('duties.show', $this->duty))->assertOk();
    asUser($this->member)->get(route('duties.show', $pastDuty))->assertOk();
    asUser($this->member)->get(route('duties.show', $strangersDuty))->assertForbidden();
});

test('completes a task assigned to them but cannot delete it', function (): void {
    $task = Task::factory()->forMeeting(Meeting::factory()->hasAttached($this->institution)->create())
        ->create(['action_type' => ActionType::Manual]);
    $task->users()->attach($this->member);

    asUser($this->member)
        ->post(route('tasks.updateCompletionStatus', $task), ['completed' => true])
        ->assertSessionHasNoErrors();
    asUser($this->member)->delete(route('tasks.destroy', $task))->assertForbidden();

    expect($task->fresh()->completed_at)->not->toBeNull();
});

test('comments on a record they can see', function (): void {
    asUser($this->member)
        ->postJson(route('api.v1.admin.comments.store', ['commentableType' => 'institution', 'commentableId' => $this->institution->id]), ['body' => '<p>Kada kitas posėdis?</p>'])
        ->assertCreated();
});

test('reads enabled padalinys goals without a role, but cannot edit or delete them', function (): void {
    $this->tenant->update(['goals_enabled' => true]);
    $goal = Goal::factory()->create(['tenant_id' => $this->tenant->id]);

    asUser($this->member)->get(route('goals.index'))->assertOk();
    asUser($this->member)->get(route('goals.show', $goal))->assertOk();

    expect($this->member->can('update', $goal))->toBeFalse()
        ->and($this->member->can('delete', $goal))->toBeFalse();
});
