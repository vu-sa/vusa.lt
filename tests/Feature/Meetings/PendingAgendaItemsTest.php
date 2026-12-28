<?php

use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use App\Enums\TenantType;
use App\Http\Requests\InstitutionLinks\InstitutionPassesRequest;
use App\Http\Requests\StoreAgendaItemsRequest;
use App\Http\Requests\StoreMeetingRequest;
use App\Models\AgendaItemHandoff;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionLink;
use App\Models\InstitutionSecretary;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use App\Services\Meetings\PendingAgendaItems;
use App\Services\Meetings\PendingAgendaItemsPresenter;
use App\Settings\MeetingSettings;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(now()->setDate(2032, 8, 15)->setTime(12, 0));
    [$this->facultyTenant, $this->centralTenant] = Tenant::query()->where('type', TenantType::Padalinys)->orderBy('id')->take(2)->get()->all();
    $this->faculty = Institution::factory()->for($this->facultyTenant)->create(['name' => ['lt' => 'Fakulteto komisija', 'en' => 'Faculty commission']]);
    $this->central = Institution::factory()->for($this->centralTenant)->create(['name' => ['lt' => 'Centrinė komisija', 'en' => 'Central commission']]);
    $this->link = InstitutionLink::factory()->create([
        'source_institution_id' => $this->central->id,
        'target_institution_id' => $this->faculty->id,
        'passes' => ['staff_evaluation' => ['position' => ['professor']]],
    ]);
    $this->originMeeting = Meeting::factory()->hasAttached($this->faculty)->create(['start_time' => now()->subDay()]);
    $this->data = [
        'full_name' => 'Žydrūnė Šimkūnaitė',
        'position' => 'professor',
        'procedure' => 'attestation',
    ];
});

function waitingEvaluation(Meeting $meeting, array $data, array $decisions = ['positive']): AgendaItem
{
    $item = AgendaItem::factory()->for($meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => $data + ['student_grounds' => 'Saugomi privatūs argumentai'],
    ]);

    foreach ($decisions as $decision) {
        Vote::factory()->additional()->for($item)->create(['decision' => $decision, 'student_vote' => 'negative', 'student_benefit' => 'negative']);
    }

    $item->update(['confirmed_at' => now()]);

    return $item;
}

function agendaHandoffSecretary(Institution $institution): User
{
    $user = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $institution->tenant);
    $term = Cadence::factory()->forYear(now()->year)->for($institution)->create();
    InstitutionSecretary::create([
        'institution_id' => $institution->id,
        'cadence_id' => $term->id,
        'user_id' => $user->id,
    ]);

    return $user;
}

test('only accepted, filled voting templates matching a pass rule wait at the other body', function (string $condition, bool $waits): void {
    $decisions = match ($condition) {
        'empty' => [],
        'undecided' => [null],
        'negative' => ['negative'],
        'neutral' => ['neutral'],
        'mixed' => ['positive', 'negative'],
        'main-approves' => ['negative'],
        default => ['positive', 'positive'],
    };
    $item = waitingEvaluation($this->originMeeting, $this->data, $decisions);

    match ($condition) {
        'main-approves' => Vote::factory()->main()->positive()->for($item)->create(),
        'unconfirmed' => $item->clearConfirmation(),
        'unfilled' => $item->update(['template_data' => ['full_name' => null]]),
        'wrong-position' => $item->update(['template_data' => array_replace($this->data, ['position' => 'associate_professor'])]),
        'untemplated' => $item->update(['template' => null]),
        'informational' => $item->update(['type' => AgendaItemType::Informational]),
        'deferred' => $item->update(['type' => AgendaItemType::Deferred]),
        'trashed-origin' => $this->originMeeting->delete(),
        'joint-origin' => $this->originMeeting->institutions()->attach($this->central),
        'no-pass-rule' => $this->link->update(['passes' => null]),
        'dismissed' => AgendaItemHandoff::factory()->for($item, 'originItem')->for($this->central)->create(['dismissed_at' => now()]),
        default => null,
    };

    if ($condition !== 'unconfirmed') {
        $item->refresh()->update(['confirmed_at' => now()]);
    }

    $entries = app(PendingAgendaItems::class)->waiting([$this->central->id]);
    expect(array_column($entries, 'item'))->toHaveCount((int) $waits);
    if ($waits) {
        expect($entries[0]['item']->id)->toBe($item->id)
            ->and($entries[0]['origin']->id)->toBe($this->faculty->id);
    }
})->with([
    'approved' => ['approved', true],
    'unconfirmed' => ['unconfirmed', false],
    'main vote overrides other votes' => ['main-approves', true],
    'no votes' => ['empty', false],
    'unanswered vote' => ['undecided', false],
    'negative' => ['negative', false],
    'neutral' => ['neutral', false],
    'mixed' => ['mixed', false],
    'missing template' => ['untemplated', false],
    'missing required field' => ['unfilled', false],
    'position outside filter' => ['wrong-position', false],
    'information' => ['informational', false],
    'deferred' => ['deferred', false],
    'trashed origin meeting' => ['trashed-origin', false],
    'receiver already at the origin meeting' => ['joint-origin', false],
    'no pass rule' => ['no-pass-rule', false],
    'dismissed' => ['dismissed', false],
]);

test('orders by confirmation time even when a vote was edited more recently', function (): void {
    $first = waitingEvaluation($this->originMeeting, $this->data, ['positive', 'positive']);
    $this->travel(20)->minutes();
    $second = waitingEvaluation($this->originMeeting, $this->data);
    $this->travel(20)->minutes();
    $first->votes()->orderBy('id')->firstOrFail()->update(['note' => ['lt' => 'Pastaba']]);

    $rows = app(PendingAgendaItems::class)->waiting([$this->central->id]);

    expect($rows[0]['item']->id)->toBe($first->id)
        ->and($rows[1]['item']->id)->toBe($second->id)
        ->and($rows[1]['confirmed_at']->toISOString())->toBe($second->confirmed_at->toISOString());
});

test('the secretary gets carried fields without the original link or reasoning and an unrelated rep cannot read the list', function (): void {
    $item = waitingEvaluation($this->originMeeting, $this->data);
    $secretary = agendaHandoffSecretary($this->central);
    $unrelated = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, Tenant::main());
    $url = route('api.v1.admin.institutions.pendingAgendaItems', $this->central);

    expect(Gate::forUser($secretary)->allows('view', $item))->toBeFalse();

    asUser($secretary)->getJson($url)
        ->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.can_handle', true)
        ->assertJsonPath('data.items.0.id', $item->id)
        ->assertJsonPath('data.items.0.template_data', $this->data)
        ->assertJsonPath('data.items.0.url', null)
        ->assertJsonCount(1, 'data.schemas')
        ->assertJsonPath('data.schemas.0.key', 'staff_evaluation')
        ->assertJsonPath('data.dismissed', [])
        ->assertDontSee('Saugomi privatūs argumentai');

    asUser($unrelated)->getJson($url)->assertForbidden()->assertDontSee($item->id);

    asUser($secretary)->get(route('institutions.show', $this->central))->assertInertia(fn (Assert $page) => $page
        ->missing('pendingAgendaItems')
        ->loadDeferredProps('default', fn (Assert $deferred) => $deferred
            ->where('pendingAgendaItems.items.0.id', $item->id)
            ->where('pendingAgendaItems.items.0.url', null)
            ->etc())
        ->etc());
});

test('a reader of the source may see a waiting row without being able to handle it', function (): void {
    $item = waitingEvaluation($this->originMeeting, $this->data);
    $viewer = User::factory()->create();
    $viewer->duties()->attach(Duty::factory()->for($this->faculty)->create(), ['start_date' => now()->subWeek()]);

    $data = PendingAgendaItemsPresenter::forInstitution($this->central, $viewer);

    expect($data['items'][0]['url'])->toBe(route('agendaItems.show', $item))
        ->and($data['can_handle'])->toBeFalse()
        ->and($data['dismissed'])->toBeEmpty();
});

test('adds a waiting item through either creation route using submitted carried fields', function (string $route): void {
    $origin = waitingEvaluation($this->originMeeting, $this->data);
    $editor = agendaHandoffSecretary($this->central);
    $corrected = array_replace($this->data, ['full_name' => 'Žydrūnė Šimkūnaitė Jonaitienė']);
    $meeting = $route === 'agendaItems.store'
        ? Meeting::factory()->hasAttached($this->central)->create()
        : null;
    $payload = $meeting
        ? ['meeting_id' => $meeting->id, 'originItemIds' => [$origin->id], 'templates' => ['staff_evaluation'], 'templateData' => [$corrected]]
        : ['institution_id' => $this->central->id, 'start_time' => now()->addDay()->toDateTimeString(), 'agendaItems' => [
            ['order' => 1, 'origin_item_id' => $origin->id, 'template' => 'staff_evaluation', 'template_data' => $corrected],
        ]];

    asUser($editor)->post(route($route), $payload)->assertRedirect()->assertSessionHasNoErrors();

    $meeting ??= $this->central->meetings()->sole();
    $added = $meeting->agendaItems()->sole();
    $handoff = AgendaItemHandoff::query()->sole();
    expect($this->central->agendaTemplates())->toBe([])
        ->and($added->template_data)->toBe($corrected)
        ->and($added->votes)->toBeEmpty()
        ->and($added->note)->toBeNull()
        ->and($handoff->origin_item_id)->toBe($origin->id)
        ->and($handoff->agenda_item_id)->toBe($added->id)
        ->and($handoff->institution_id)->toBe($this->central->id)
        ->and(json_encode($added->toArray(), JSON_UNESCAPED_UNICODE))->not->toContain($corrected['full_name'])
        ->and(json_encode($added->toSearchableArray(), JSON_UNESCAPED_UNICODE))->not->toContain($corrected['full_name'])
        ->and($added->activitiesAsSubject()->get()->toJson(JSON_UNESCAPED_UNICODE))->not->toContain($corrected['full_name']);

    $history = asUser($editor)->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => 'agendaItem', 'subjectId' => $added->id]));
    $history->assertOk()->assertDontSee($corrected['full_name']);

    asUser($editor)->post(route($route), $payload)
        ->assertSessionHasErrors($route === 'agendaItems.store' ? 'originItemIds.0' : 'agendaItems.0.origin_item_id');

    expect($this->central->meetings()->count())->toBe(1)
        ->and($meeting->agendaItems()->count())->toBe(1)
        ->and(AgendaItemHandoff::query()->count())->toBe(1);
})->with(['agendaItems.store', 'meetings.store']);

test('both creation routes reject a duplicate, wrong body, or non-carried data', function (string $attempt): void {
    $origin = waitingEvaluation($this->originMeeting, $this->data);
    $receiver = $attempt === 'wrong-body' ? Institution::factory()->for($this->centralTenant)->create() : $this->central;
    $meeting = Meeting::factory()->hasAttached($receiver)->create();
    $editor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->centralTenant);
    $data = $this->data;
    if ($attempt === 'reasoning') {
        $data['student_grounds'] = 'Saugomi privatūs argumentai';
    }
    $origins = $attempt === 'duplicate' ? [$origin->id, $origin->id] : [$origin->id];
    $rows = [];
    foreach ($origins as $index => $id) {
        $rows[] = ['order' => $index + 1, 'origin_item_id' => $id, 'template' => 'staff_evaluation', 'template_data' => $data];
    }

    [$bulkError, $wizardError] = match ($attempt) {
        'duplicate' => ['originItemIds.1', 'agendaItems.1.origin_item_id'],
        'reasoning' => ['templateData.0', 'agendaItems.0.template_data'],
        default => ['originItemIds.0', 'agendaItems.0.origin_item_id'],
    };

    asUser($editor)->post(route('agendaItems.store'), [
        'meeting_id' => $meeting->id, 'originItemIds' => $origins,
        'templates' => array_column($rows, 'template'), 'templateData' => array_column($rows, 'template_data'),
    ])->assertSessionHasErrors($bulkError);

    asUser($editor)->post(route('meetings.store'), [
        'institution_id' => $receiver->id, 'start_time' => now()->addDay()->toDateTimeString(), 'agendaItems' => $rows,
    ])->assertSessionHasErrors($wizardError);

    expect($receiver->meetings()->count())->toBe(1)
        ->and($meeting->agendaItems()->count())->toBe(0);
})->with(['duplicate', 'wrong-body', 'reasoning']);

test('a joint meeting lists the item once and records the handoff for each receiver', function (): void {
    $item = waitingEvaluation($this->originMeeting, $this->data);
    $editor = agendaHandoffSecretary($this->central);
    $other = Institution::factory()->for($this->centralTenant)->create();
    InstitutionLink::factory()->create([
        'source_institution_id' => $other->id, 'target_institution_id' => $this->faculty->id, 'passes' => ['staff_evaluation' => []],
    ]);
    $meeting = Meeting::factory()->hasAttached([$this->central, $other])->create();

    asUser($editor)->get(route('meetings.show', $meeting))->assertInertia(fn (Assert $page) => $page
        ->missing('pendingAgendaItems')
        ->loadDeferredProps('default', fn (Assert $deferred) => $deferred
            ->has('pendingAgendaItems.items', 1)
            ->where('pendingAgendaItems.items.0.id', $item->id)
            ->has('pendingAgendaItems.schemas', 1)
            ->etc())
        ->etc());

    asUser($editor)->post(route('agendaItems.store'), [
        'meeting_id' => $meeting->id, 'originItemIds' => [$item->id], 'templates' => ['staff_evaluation'], 'templateData' => [$this->data],
    ])->assertSessionHasNoErrors();

    expect(AgendaItemHandoff::query()->where('agenda_item_id', $meeting->agendaItems()->sole()->id)->pluck('institution_id')->all())
        ->toEqualCanonicalizing([$this->central->id, $other->id]);
});

test('a listed item starts waiting again when its item or meeting is removed', function (string $remove): void {
    $item = waitingEvaluation($this->originMeeting, $this->data);
    $meeting = Meeting::factory()->hasAttached($this->central)->create();
    $listed = AgendaItem::factory()->for($meeting)->create();
    AgendaItemHandoff::factory()->for($item, 'originItem')->for($this->central)->for($listed)->create();

    $pending = app(PendingAgendaItems::class);
    expect($pending->waiting([$this->central->id]))->toBeEmpty();

    match ($remove) {
        'item' => $listed->delete(),
        'meeting' => $meeting->delete(),
        'force' => $meeting->forceDelete(),
    };

    expect($pending->waiting([$this->central->id])[0]['item']->id)->toBe($item->id);
})->with(['item', 'meeting', 'force']);

test('only a handler can dismiss or restore the right origin and dismissed items are listed separately', function (): void {
    $item = waitingEvaluation($this->originMeeting, $this->data);
    $editor = agendaHandoffSecretary($this->central);
    $outsider = User::factory()->create();
    $dismiss = route('institutions.pendingAgendaItems.dismiss', [$this->central, $item]);
    $restore = route('institutions.pendingAgendaItems.restore', [$this->central, $item]);
    $list = route('api.v1.admin.institutions.pendingAgendaItems', $this->central);

    asUser($outsider)->post($dismiss)->assertForbidden();
    asUser($editor)->delete($restore)->assertNotFound();
    asUser($editor)->post($dismiss)->assertRedirect()->assertSessionHas('success');
    asUser($editor)->post($dismiss)->assertNotFound();
    asUser($outsider)->delete($restore)->assertForbidden();
    asUser($editor)->getJson($list)->assertJsonPath('data.items', [])->assertJsonPath('data.dismissed.0.id', $item->id);
    asUser($editor)->delete($restore)->assertRedirect()->assertSessionHas('success');
    asUser($editor)->getJson($list)->assertJsonPath('data.items.0.id', $item->id)->assertJsonPath('data.dismissed', []);
});

test('full item pages show both ends of a handoff and hide the destination result from the source viewer', function (): void {
    $item = waitingEvaluation($this->originMeeting, $this->data);
    $destinationViewer = agendaHandoffSecretary($this->central);
    $sourceViewer = User::factory()->create();
    $sourceViewer->duties()->attach(Duty::factory()->for($this->faculty)->create(), ['start_date' => now()->subWeek()]);

    asUser($sourceViewer)->get(route('agendaItems.show', $item))->assertInertia(fn (Assert $page) => $page
        ->where('handoff.from', null)->where('handoff.to.0.status', 'waiting')->etc());

    $destinationMeeting = Meeting::factory()->hasAttached($this->central)->create(['start_time' => now()]);
    $listed = waitingEvaluation($destinationMeeting, $this->data);
    AgendaItemHandoff::factory()->for($item, 'originItem')->for($this->central)->for($listed)->create();
    Vote::factory()->additional()->for($item)->create(['decision' => 'positive', 'student_vote' => 'positive']);

    asUser($destinationViewer)->get(route('agendaItems.show', $listed))->assertInertia(fn (Assert $page) => $page
        ->where('handoff.from.decision', null)
        ->where('handoff.from.student_vote', null)
        ->where('handoff.from.student_position', [])
        ->etc());

    $item->refresh()->update(['confirmed_at' => now()]);

    asUser($destinationViewer)->get(route('agendaItems.show', $listed))->assertInertia(fn (Assert $page) => $page
        ->where('handoff.from.institution', $this->faculty->name)
        ->where('handoff.from.meeting_date', $this->originMeeting->start_time->toISOString())
        ->where('handoff.from.decision', 'positive')
        ->where('handoff.from.student_vote', null)
        ->where('handoff.from.url', null)
        ->etc());

    asUser($sourceViewer)->get(route('agendaItems.show', $item))->assertInertia(fn (Assert $page) => $page
        ->where('handoff.to.0.status', 'listed')
        ->where('handoff.to.0.meeting_date', $destinationMeeting->start_time->toISOString())
        ->where('handoff.to.0.decision', null)
        ->where('handoff.to.0.url', null)
        ->etc());
});

test('both ends of a handoff show who sits in each institution today, even one that is not public', function (): void {
    $item = waitingEvaluation($this->originMeeting, $this->data);
    $this->central->update(['is_public' => false]);
    [$here, $there, $former] = User::factory()->count(3)->create()->all();
    $here->duties()->attach(Duty::factory()->for($this->faculty)->create(), ['start_date' => now()->subWeek()]);
    $there->duties()->attach($seat = Duty::factory()->for($this->central)->create(), ['start_date' => now()->subWeek()]);
    $former->duties()->attach($seat, ['start_date' => now()->subYear(), 'end_date' => now()->subMonth()]);
    $person = fn (User $user): array => [['id' => $user->id, 'name' => $user->name, 'profile_photo_path' => $user->profile_photo_path]];

    asUser($here)->get(route('agendaItems.show', $item))->assertInertia(fn (Assert $page) => $page
        ->where('handoff.here', $person($here))
        ->where('handoff.to.0.members', $person($there))
        ->etc());

    $page = route('institutions.pendingAgendaItems.show', [$this->central, $item]);
    asUser(agendaHandoffSecretary($this->central))->get($page)->assertInertia(fn (Assert $page) => $page
        ->where('item.from.members', $person($here))
        ->where('institution.members', $person($there))
        ->etc());
});

test('editing a past receiving meeting does not give access to a waiting origin', function (): void {
    $origin = waitingEvaluation($this->originMeeting, $this->data);
    $meeting = Meeting::factory()->hasAttached($this->central)->create(['start_time' => now()->subMonth()]);
    $formerMember = User::factory()->create();
    $formerMember->duties()->attach(Duty::factory()->for($this->central)->create(), [
        'start_date' => now()->subYear(), 'end_date' => now()->subWeek(),
    ]);

    expect(Gate::forUser($formerMember)->allows('createFor', [AgendaItem::class, $meeting]))->toBeTrue()
        ->and(Gate::forUser($formerMember)->allows('createFor', [Meeting::class, $this->central]))->toBeFalse()
        ->and(Gate::forUser($formerMember)->allows('view', $origin))->toBeFalse();

    asUser($formerMember)->post(route('agendaItems.store'), [
        'meeting_id' => $meeting->id, 'originItemIds' => [$origin->id],
        'templates' => ['staff_evaluation'], 'templateData' => [$this->data],
    ])->assertSessionHasErrors('originItemIds.0');

    expect($meeting->agendaItems()->count())->toBe(0);
});

test('the overview previews five visible waiting rows across the viewer’s own bodies', function (): void {
    $viewer = agendaHandoffSecretary($this->central);
    $own = waitingEvaluation($this->originMeeting, $this->data);
    for ($index = 0; $index < 5; $index++) {
        $this->travel(1)->minute();
        waitingEvaluation($this->originMeeting, $this->data);
    }
    $elsewhere = Institution::factory()->for($this->centralTenant)->create();
    InstitutionLink::factory()->create([
        'source_institution_id' => $elsewhere->id, 'target_institution_id' => $this->faculty->id,
        'passes' => ['staff_evaluation' => []],
    ]);

    asUser($viewer)->get(route('dashboard.atstovavimas'))->assertInertia(fn (Assert $page) => $page
        ->missing('pendingAgendaItems')
        ->loadDeferredProps('default', fn (Assert $deferred) => $deferred
            ->where('pendingAgendaItems.total', 6)
            ->has('pendingAgendaItems.items', 5)
            ->where('pendingAgendaItems.items.0.id', $own->id)
            ->where('pendingAgendaItems.items.0.receiver.id', $this->central->id)
            ->etc())
        ->etc());
});

test('both creation routes recheck waiting status after request validation before creating records', function (bool $bulk): void {
    $origin = waitingEvaluation($this->originMeeting, $this->data);
    $editor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->centralTenant);
    $meeting = $bulk ? Meeting::factory()->hasAttached($this->central)->create() : null;
    $route = $bulk ? 'agendaItems.store' : 'meetings.store';
    $payload = $bulk
        ? ['meeting_id' => $meeting->id, 'originItemIds' => [$origin->id], 'templates' => ['staff_evaluation'], 'templateData' => [$this->data]]
        : ['institution_id' => $this->central->id, 'start_time' => now()->addDay()->toDateTimeString(), 'agendaItems' => [
            ['order' => 1, 'origin_item_id' => $origin->id, 'template' => 'staff_evaluation', 'template_data' => $this->data],
        ]];

    app()->afterResolving($bulk ? StoreAgendaItemsRequest::class : StoreMeetingRequest::class, function () use ($origin): void {
        AgendaItemHandoff::factory()->for($origin, 'originItem')->for($this->central)->create(['dismissed_at' => now()]);
    });

    asUser($editor)->post(route($route), $payload)
        ->assertSessionHasErrors($bulk ? 'originItemIds.0' : 'agendaItems.0.origin_item_id');

    expect($this->central->meetings()->count())->toBe((int) $bulk)
        ->and($meeting?->agendaItems()->count() ?? 0)->toBe(0);
})->with(['bulk add' => true, 'meeting recording' => false]);

test('handoff history stays off read-only and redacted agenda pages', function (bool $private): void {
    $type = InstitutionType::factory()->create();
    $this->faculty->types()->attach($type);
    app(MeetingSettings::class)->fill(['public_meeting_institution_type_ids' => [$type->id]])->save();
    $item = $private ? waitingEvaluation($this->originMeeting, $this->data) : AgendaItem::factory()->for($this->originMeeting)->create();
    $viewer = User::factory()->create();

    asUser($viewer)->get(route('agendaItems.show', $item))->assertInertia(fn (Assert $page) => $page
        ->where('readOnly', true)
        ->where('isRedacted', $private)
        ->missing('handoff')
        ->etc());
})->with(['redacted' => true, 'read-only' => false]);

test('a dismissed item leaves the list once it would no longer wait', function (string $change): void {
    $item = waitingEvaluation($this->originMeeting, $this->data);
    AgendaItemHandoff::factory()->for($item, 'originItem')->for($this->central)->create(['agenda_item_id' => null, 'dismissed_at' => now()]);
    $editor = agendaHandoffSecretary($this->central);

    expect(PendingAgendaItemsPresenter::forInstitution($this->central, $editor)['dismissed'])->toHaveCount(1);

    match ($change) {
        'decision' => $item->votes()->first()->update(['decision' => 'negative']),
        'position' => $item->update(['template_data' => array_replace($this->data, ['position' => 'associate_professor'])]),
        'rule' => $this->link->update(['passes' => null]),
        'undo' => $item->clearConfirmation(),
    };

    expect(PendingAgendaItemsPresenter::forInstitution($this->central, $editor)['dismissed'])->toBeEmpty();
})->with(['decision', 'position', 'rule', 'undo']);

test('an item handled by one body still waits at another with a different rule', function (): void {
    $item = waitingEvaluation($this->originMeeting, $this->data);
    $other = Institution::factory()->for($this->centralTenant)->create();
    InstitutionLink::factory()->create([
        'source_institution_id' => $other->id, 'target_institution_id' => $this->faculty->id, 'passes' => ['staff_evaluation' => []],
    ]);
    AgendaItemHandoff::factory()->for($item, 'originItem')->for($this->central)->create(['agenda_item_id' => null, 'dismissed_at' => now()]);

    $pending = app(PendingAgendaItems::class);
    $waiting = $pending->waiting([$this->central->id, $other->id]);
    $item->clearConfirmation();

    expect(array_map(fn (array $entry): string => $entry['receiver']->id, $pending->entriesOnceConfirmed($item)))->toBe([$other->id])
        ->and(array_map(fn (array $entry): string => $entry['receiver']->id, $waiting))->toBe([$other->id]);
});

test('restoring the receiving meeting after a dismissal shows the item as listed', function (): void {
    $item = waitingEvaluation($this->originMeeting, $this->data);
    $listed = AgendaItem::factory()->for(Meeting::factory()->hasAttached($this->central))->create();
    AgendaItemHandoff::factory()->for($item, 'originItem')->for($this->central)->for($listed)->create(['dismissed_at' => now()]);

    expect(PendingAgendaItemsPresenter::handoff($item, agendaHandoffSecretary($this->central))['to'][0]['status'])->toBe('listed');
});

test('an ordinary item can follow a plain rule, which no form offers yet', function (): void {
    $item = AgendaItem::factory()->for($this->originMeeting)->create(['type' => AgendaItemType::Voting, 'title' => ['lt' => 'Vidinis klausimas'], 'is_private' => true]);
    Vote::factory()->main()->positive()->for($item)->create(['student_vote' => 'positive']);
    $editor = agendaHandoffSecretary($this->faculty);
    $waiting = fn (): array => app(PendingAgendaItems::class)->waiting([$this->central->id]);
    $confirm = fn () => asUser($editor)->post(route('agendaItems.confirmation.store', $item))->assertRedirect();

    $confirm();
    expect($item->fresh()->confirmed_at)->toBeNull();

    $this->link->update(['passes' => [PendingAgendaItems::PLAIN => []]]);
    asUser($editor)->post(route('meetings.agendaConfirmation.store', $this->originMeeting));
    expect($item->fresh()->confirmed_at)->toBeNull();

    $confirm();
    expect($waiting())->toHaveCount(1);

    $row = fn (User $viewer): array => PendingAgendaItemsPresenter::forInstitution($this->central, $viewer);
    expect($row(agendaHandoffSecretary($this->central))['items'][0])->toMatchArray(['template' => null, 'template_data' => [], 'title' => __('meetings.privacy.hidden_title'), 'url' => null])
        ->and($row($editor)['items'][0]['title'])->toBe('Vidinis klausimas')
        ->and($row($editor)['schemas'])->toBeEmpty();

    $request = new class extends InstitutionPassesRequest
    {
        public function rules(): array
        {
            return $this->passRules();
        }
    };
    expect(Validator::make(['passes' => [PendingAgendaItems::PLAIN => []]], $request->rules())->errors()->has('passes'))->toBeTrue();
});
