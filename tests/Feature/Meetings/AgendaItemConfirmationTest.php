<?php

use App\Actions\Meetings\ConfirmAgendaItems;
use App\Actions\Meetings\NotifyWaitingAgendaItems;
use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use App\Enums\ResponsibilityPurpose;
use App\Models\AgendaItemHandoff;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionLink;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use App\Notifications\AgendaItemsWaitingNotification;
use App\Notifications\MeetingAgendaCompletedNotification;
use App\Notifications\TaskAutoCompletedNotification;
use App\Services\AgendaItemPresenter;
use App\Services\MeetingCompletionService;
use App\Services\Meetings\IncompleteMeetingQueries;
use App\Services\Meetings\PendingAgendaItems;
use App\Settings\MeetingSettings;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Notification::fake();
    $this->travelTo(now()->startOfSecond());
    $tenant = Tenant::query()->where('alias', 'vusa')->firstOrFail();
    $this->withSession(['lang' => 'lt']);
    $this->institutionType = InstitutionType::factory()->create();
    $this->origin = Institution::factory()->for($tenant)->hasAttached($this->institutionType, [], 'types')->create();
    $this->editor = User::factory()->create();
    addAgendaConfirmationRepresentative($this->editor, $this->origin);
    $this->receiver = Institution::factory()->for($tenant)->create();
    $this->meeting = Meeting::factory()->hasAttached($this->origin)->create(['start_time' => now()->subDay()]);
    InstitutionLink::factory()->create([
        'source_institution_id' => $this->receiver->id,
        'target_institution_id' => $this->origin->id,
        'passes' => ['staff_evaluation' => []],
    ]);
    $this->templateData = ['full_name' => 'Vardenis Pavardenis', 'position' => 'professor', 'procedure' => 'attestation'];
    $this->item = AgendaItem::factory()->for($this->meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => $this->templateData,
        'order' => 1,
    ]);
    $this->vote = Vote::factory()->for($this->item)->positive()->create();
});

function addAgendaConfirmationRepresentative(User $user, Institution $institution): void
{
    $duty = Duty::factory()->for($institution)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
    $user->duties()->attach($duty, ['start_date' => now()->subWeek()]);
}

test('confirmation immediately passes an accepted item once and undo removes it from the waiting list', function (): void {
    $recipient = User::factory()->create();
    addAgendaConfirmationRepresentative($recipient, $this->receiver);
    addAgendaConfirmationRepresentative($this->editor, $this->receiver);
    $waiting = fn () => app(PendingAgendaItems::class)->waiting([$this->receiver->id]);

    expect($waiting())->toBeEmpty();

    $url = route('agendaItems.confirmation.store', $this->item);
    asUser($this->editor)->post($url)->assertRedirect()->assertSessionHas('success', __('messages.agenda_item.confirmed'));

    expect($this->item->refresh()->confirmed_at->toISOString())->toBe(now()->toISOString())
        ->and($this->item->confirmed_by)->toBe($this->editor->id)
        ->and($waiting())->toHaveCount(1)
        ->and(AgendaItemHandoff::query()->sole()->notified_at)->not->toBeNull();

    Notification::assertSentToTimes($recipient, AgendaItemsWaitingNotification::class, 1);
    Notification::assertNotSentTo($this->editor, AgendaItemsWaitingNotification::class);

    $this->travel(1)->minute();
    $secondEditor = User::factory()->create();
    addAgendaConfirmationRepresentative($secondEditor, $this->origin);
    asUser($secondEditor)->post($url)->assertSessionHas('success', __('messages.agenda_item.confirmed'));
    expect($this->item->fresh()->confirmed_at->equalTo($this->item->confirmed_at))->toBeTrue()
        ->and($this->item->fresh()->confirmed_by)->toBe($this->editor->id);
    Notification::assertSentToTimes($recipient, AgendaItemsWaitingNotification::class, 1);

    asUser($this->editor)->delete(route('agendaItems.confirmation.destroy', $this->item))
        ->assertRedirect()->assertSessionHas('success', __('messages.agenda_item.confirmation_removed'));

    expect($this->item->refresh()->confirmed_at)->toBeNull()
        ->and($this->item->confirmed_by)->toBeNull()
        ->and($waiting())->toBeEmpty();
});

test('bulk confirms eligible items and groups their notice while skipping unfinished items', function (): void {
    $recipient = User::factory()->create();
    addAgendaConfirmationRepresentative($recipient, $this->receiver);
    [$another, $unfinished] = AgendaItem::factory()->for($this->meeting)->count(2)->create([
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => $this->templateData,
    ])->all();
    Vote::factory()->for($another)->positive()->create();
    $voteFree = AgendaItem::factory()->for($this->meeting)->informational()->create([
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => $this->templateData,
    ]);

    asUser($this->editor)->post(route('meetings.agendaConfirmation.store', $this->meeting))
        ->assertRedirect()->assertSessionHas('success', trans_choice('messages.agenda_item.confirmed_many', 3));

    expect($this->item->fresh()->confirmed_by)->toBe($this->editor->id)
        ->and($another->fresh()->confirmed_by)->toBe($this->editor->id)
        ->and($voteFree->fresh()->confirmed_by)->toBe($this->editor->id)
        ->and($unfinished->fresh()->confirmed_at)->toBeNull()
        ->and(AgendaItemHandoff::query()->whereNotNull('notified_at')->count())->toBe(2);

    Notification::assertSentToTimes($recipient, AgendaItemsWaitingNotification::class, 1);
});

test('an item nobody else heard about stays untold until someone new can be told', function (): void {
    addAgendaConfirmationRepresentative($this->editor, $this->receiver);
    asUser($this->editor)->post(route('agendaItems.confirmation.store', $this->item))->assertRedirect();

    expect(AgendaItemHandoff::query()->exists())->toBeFalse();
    Notification::assertNotSentTo($this->editor, AgendaItemsWaitingNotification::class);

    $recipient = User::factory()->create();
    addAgendaConfirmationRepresentative($recipient, $this->receiver);
    app(NotifyWaitingAgendaItems::class)->execute();

    expect(AgendaItemHandoff::query()->sole()->notified_at)->not->toBeNull();
    Notification::assertSentToTimes($recipient, AgendaItemsWaitingNotification::class, 1);
});

test('a rejected item can be confirmed without waiting or notifying the next body', function (): void {
    $recipient = User::factory()->create();
    addAgendaConfirmationRepresentative($recipient, $this->receiver);
    $this->vote->update(['decision' => 'negative']);

    asUser($this->editor)->post(route('agendaItems.confirmation.store', $this->item))->assertRedirect();

    expect($this->item->fresh()->confirmed_at)->not->toBeNull()
        ->and(AgendaItemHandoff::query()->exists())->toBeFalse();
    Notification::assertNotSentTo($recipient, AgendaItemsWaitingNotification::class);
});

test('a rolled-back confirmation never marks a handoff or sends a notice', function (): void {
    $recipient = User::factory()->create();
    addAgendaConfirmationRepresentative($recipient, $this->receiver);

    DB::beginTransaction();
    try {
        expect(ConfirmAgendaItems::execute($this->meeting, [$this->item->id], $this->editor))->toBe(1)
            ->and(AgendaItemHandoff::query()->exists())->toBeFalse();
        Notification::assertNothingSent();
    } finally {
        DB::rollBack();
    }

    expect($this->item->fresh()->confirmed_at)->toBeNull()
        ->and(AgendaItemHandoff::query()->exists())->toBeFalse();
});

test('refuses confirmation and undo outside the editor’s tenant', function (): void {
    $otherTenant = Tenant::query()->whereKeyNot($this->origin->tenant_id)->firstOrFail();
    $outsider = makeTenantUserWithRole('redaguoti-vusalt-padalinio-puslapio-informacija', $otherTenant);

    asUser($outsider)->post(route('agendaItems.confirmation.store', $this->item))->assertForbidden();
    asUser($outsider)->post(route('meetings.agendaConfirmation.store', $this->meeting))->assertForbidden();
    expect($this->item->fresh()->confirmed_at)->toBeNull();

    asUser($this->editor)->post(route('agendaItems.confirmation.store', $this->item))->assertRedirect();
    asUser($outsider)->delete(route('agendaItems.confirmation.destroy', $this->item))->assertForbidden();
    expect($this->item->fresh()->confirmed_by)->toBe($this->editor->id);
});

test('refuses an item with missing details or a missing vote outcome', function (bool $missingDetails): void {
    if ($missingDetails) {
        $this->item->update(['template_data' => ['full_name' => null]]);
    } else {
        $this->vote->update(['decision' => null]);
    }

    asUser($this->editor)->post(route('agendaItems.confirmation.store', $this->item))
        ->assertRedirect()->assertSessionHas('error', __('messages.agenda_item.not_filled'));

    expect($this->item->fresh()->confirmed_at)->toBeNull();
})->with(['details' => true, 'vote' => false]);

test('an agenda item in a trashed meeting returns 404 on confirmation routes', function (): void {
    $this->meeting->delete();

    asUser($this->editor)->post(route('agendaItems.confirmation.store', $this->item))->assertNotFound();
    asUser($this->editor)->delete(route('agendaItems.confirmation.destroy', $this->item))->assertNotFound();
    asUser($this->editor)->post(route('meetings.agendaConfirmation.store', $this->meeting))->assertNotFound();
});

test('completes the task only once confirmed and reopens it when confirmation is cleared', function (string $edit): void {
    $task = $this->meeting->tasks()->where('action_type', ActionType::AgendaCompletion)->sole();

    expect($task->completed_at)->toBeNull()
        ->and($this->meeting->fresh()->completion_status)->toBe('incomplete')
        ->and($this->item->fresh()->toSearchableArray()['is_complete'])->toBeFalse();

    asUser($this->editor)->post(route('agendaItems.confirmation.store', $this->item))->assertRedirect();

    expect($task->refresh()->completed_at)->not->toBeNull()
        ->and($this->meeting->fresh()->completion_status)->toBe('complete')
        ->and($this->item->fresh()->toSearchableArray()['is_complete'])->toBeTrue();

    match ($edit) {
        'undo' => asUser($this->editor)->delete(route('agendaItems.confirmation.destroy', $this->item))->assertRedirect(),
        'vote edit' => $this->vote->update(['student_benefit' => 'negative']),
        'quiet agenda edit' => $this->item->refresh()->updateQuietly(['type' => AgendaItemType::Deferred]),
    };

    expect($task->refresh()->completed_at)->toBeNull()
        ->and($this->meeting->fresh()->completion_status)->toBe('incomplete')
        ->and($this->item->fresh()->toSearchableArray()['is_complete'])->toBeFalse();
})->with(['undo', 'vote edit', 'quiet agenda edit']);

test('SQL and PHP agree before and after confirmation', function (bool $voteFree): void {
    if ($voteFree) {
        $this->item->update(['type' => AgendaItemType::Informational]);
    }
    $incomplete = Meeting::query()->whereKey($this->meeting->id);
    IncompleteMeetingQueries::constrain($incomplete);
    $completion = app(MeetingCompletionService::class);

    expect($incomplete->exists())->toBeTrue()
        ->and($completion->calculate($this->meeting->fresh()))->toBe('incomplete')
        ->and($completion->missingActions($this->meeting->fresh()))->toBe([[
            'type' => 'agenda_item_confirmation_missing',
            'agenda_item_id' => $this->item->id,
            'title' => $this->item->title,
            'position' => 1,
        ]]);

    asUser($this->editor)->post(route('agendaItems.confirmation.store', $this->item))->assertRedirect();

    expect($incomplete->exists())->toBeFalse()
        ->and($completion->calculate($this->meeting->fresh()))->toBe('complete');
})->with(['voting' => false, 'vote-free' => true]);

test('the record exposes the exact confirmation prop to a full viewer', function (): void {
    $show = route('agendaItems.show', $this->item);
    $this->vote->update(['decision' => null]);
    asUser($this->editor)->get($show)->assertInertia(fn (Assert $page) => $page
        ->where('confirmation', ['ready' => false, 'confirmed_at' => null, 'confirmed_by' => null, 'passes_to' => [], 'if_adopted' => [['institution' => (string) $this->receiver->name, 'members' => []]], 'completes_agenda' => null])
        ->where('siblingAgendaItems.0.missing.type', 'agenda_item_vote_missing')->etc());

    $this->vote->update(['decision' => 'positive']);
    asUser($this->editor)->get($show)->assertInertia(fn (Assert $page) => $page
        ->where('confirmation', ['ready' => true, 'confirmed_at' => null, 'confirmed_by' => null, 'passes_to' => [
            ['institution' => (string) $this->receiver->name, 'members' => [], 'recipients' => [], 'already_notified' => false],
        ], 'if_adopted' => [['institution' => (string) $this->receiver->name, 'members' => []]], 'completes_agenda' => ['recipients' => [], 'followers' => 0]])
        ->where('siblingAgendaItems.0.missing.type', 'agenda_item_confirmation_missing')->etc());

    asUser($this->editor)->post(route('agendaItems.confirmation.store', $this->item))->assertRedirect();
    asUser($this->editor)->get($show)->assertInertia(fn (Assert $page) => $page
        ->where('confirmation', [
            'ready' => true, 'confirmed_at' => $this->item->fresh()->confirmed_at->toISOString(),
            'confirmed_by' => $this->editor->name, 'passes_to' => [], 'if_adopted' => [], 'completes_agenda' => null,
        ])->where('siblingAgendaItems.0.missing', null)->missing('agendaItem.confirmed_at')->missing('agendaItem.confirmed_by')->etc());

    $plain = AgendaItem::factory()->for($this->meeting)->informational()->create();
    asUser($this->editor)->get(route('agendaItems.show', $plain))->assertInertia(fn (Assert $page) => $page
        ->where('confirmation', null)->etc());
});

test('confirmation metadata is absent from redacted, read-only, public, list and search payloads', function (): void {
    app(MeetingSettings::class)->fill(['public_meeting_institution_type_ids' => [$this->institutionType->id]])->save();
    ConfirmAgendaItems::execute($this->meeting, [$this->item->id], $this->editor);
    $this->item->refresh();
    $plain = AgendaItem::factory()->for($this->meeting)->informational()->confirmed()->create(['order' => 2]);
    $viewer = User::factory()->create();

    foreach ([$this->item, $plain] as $item) {
        asUser($viewer)->get(route('agendaItems.show', $item))->assertInertia(fn (Assert $page) => $page
            ->where('readOnly', true)->where('isRedacted', (bool) $item->is_private)
            ->missing('confirmation')->missing('agendaItem.confirmed_at')->missing('agendaItem.confirmed_by')->etc());
        expect(AgendaItemPresenter::forMeetingList($item, $this->editor))->not->toHaveKey('confirmed_at')->not->toHaveKey('confirmed_by')
            ->and($item->toSearchableArray())->not->toHaveKey('confirmed_at')->not->toHaveKey('confirmed_by');
    }

    $this->get(route('publicMeetings.show', ['subdomain' => 'www', 'lang' => 'lt', 'meeting' => $this->meeting]))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('confirmation')
            ->missing('meeting.agenda_items.0.confirmed_at')->missing('meeting.agenda_items.0.confirmed_by')
            ->missing('meeting.agenda_items.1.confirmed_at')->missing('meeting.agenda_items.1.confirmed_by')->etc());
});

test('changing the item type, template or answers clears both confirmation fields', function (string $field, mixed $value): void {
    ConfirmAgendaItems::execute($this->meeting, [$this->item->id], $this->editor);
    // This instance predates the confirmation written by the action.
    $this->item->update([$field => $value]);

    expect($this->item->refresh()->confirmed_at)->toBeNull()
        ->and($this->item->confirmed_by)->toBeNull();
})->with([
    'type' => ['type', AgendaItemType::Deferred],
    'template' => ['template', null],
    'template data' => ['template_data', ['full_name' => 'Vardenis Pavardenis', 'position' => 'professor', 'procedure' => 'competition']],
]);

test('changing a material vote field clears the confirmation', function (string $field, mixed $value): void {
    ConfirmAgendaItems::execute($this->meeting, [$this->item->id], $this->editor);
    $this->vote->update([$field => $value]);

    expect($this->item->refresh()->confirmed_at)->toBeNull()
        ->and($this->item->confirmed_by)->toBeNull();
})->with([
    'decision' => ['decision', 'negative'],
    'student vote' => ['student_vote', 'negative'],
    'student benefit' => ['student_benefit', 'negative'],
    'consensus' => ['is_consensus', true],
    'main vote' => ['is_main', false],
]);

test('saves non-outcome item attributes without clearing confirmation', function (): void {
    $ordinary = AgendaItem::factory()->for($this->meeting)->informational()->confirmed()->create();
    $confirmedAt = $ordinary->confirmed_at;
    $confirmedBy = $ordinary->confirmed_by;

    $ordinary->update([
        'title' => ['lt' => 'Naujas pavadinimas'],
        'description' => ['lt' => 'Naujas aprašas'],
        'start_time' => '11:00',
        'end_time' => '11:20',
        'is_private' => true,
        'brought_by_students' => true,
    ]);

    expect($ordinary->refresh()->confirmed_at->equalTo($confirmedAt))->toBeTrue()
        ->and($ordinary->confirmed_by)->toBe($confirmedBy)
        ->and($ordinary->brought_by_students)->toBeTrue()
        ->and($ordinary->is_private)->toBeTrue()
        ->and($ordinary->title)->toBe('Naujas pavadinimas')
        ->and($ordinary->description)->toBe('Naujas aprašas')
        ->and($ordinary->start_time)->toStartWith('11:00')
        ->and($ordinary->end_time)->toStartWith('11:20');
});

test('empty optional answers sent by the form keep the confirmation', function (): void {
    $this->item->update(['confirmed_at' => now(), 'confirmed_by' => $this->editor->id]);
    $optional = array_diff(array_column($this->item->template->definition()->schema()['fields'], 'key'), array_keys(array_filter($this->templateData)));
    expect($optional)->not->toBeEmpty();

    $this->item->update(['template_data' => array_filter($this->templateData)]);
    $this->item->update(['template_data' => [...array_filter($this->templateData), ...array_fill_keys($optional, null)]]);

    expect($this->item->fresh()->confirmed_at)->not->toBeNull();
});

test('allows an explicit confirmation written with changed template answers', function (): void {
    $this->item->update(['confirmed_at' => now(), 'confirmed_by' => $this->editor->id]);
    $this->travel(1)->minute();
    $this->item->update([
        'template_data' => [...$this->templateData, 'procedure' => 'competition'],
        'confirmed_at' => now(),
        'confirmed_by' => $this->editor->id,
    ]);

    expect($this->item->refresh()->confirmed_at->equalTo(now()))->toBeTrue()
        ->and($this->item->confirmed_by)->toBe($this->editor->id);
});

test('a full autosave keeps confirmation despite reordered template keys and edits to vote labels, notes or order', function (): void {
    $otherVote = Vote::factory()->for($this->item)->additional()->positive()->create();
    ConfirmAgendaItems::execute($this->meeting, [$this->item->id], $this->editor);
    $fields = ['id', 'is_main', 'is_consensus', 'title', 'note', 'decision', 'student_vote', 'student_benefit', 'order'];
    $main = $this->vote->only($fields);
    $other = $otherVote->only($fields);
    $payload = [
        'template' => 'staff_evaluation',
        'type' => 'voting',
        'template_data' => array_reverse($this->templateData, preserve_keys: true),
        'start_time' => '10:10',
        'end_time' => '10:20',
        'votes' => [$main, $other],
    ];
    $url = route('agendaItems.update', $this->item);

    asUser($this->editor)->patch($url, $payload)->assertRedirect()->assertSessionHasNoErrors();
    expect($this->item->fresh()->confirmed_by)->toBe($this->editor->id);

    $payload['votes'][1] = array_replace($other, ['title' => ['lt' => 'Balsavimas'], 'note' => ['lt' => 'Pastaba'], 'order' => 3]);
    asUser($this->editor)->patch($url, $payload)->assertRedirect()->assertSessionHasNoErrors();
    expect($this->item->fresh()->confirmed_by)->toBe($this->editor->id)
        ->and($otherVote->refresh()->title)->toBe('Balsavimas')
        ->and($otherVote->note)->toBe('Pastaba')
        ->and($otherVote->order)->toBe(3);

    array_pop($payload['votes']);
    asUser($this->editor)->patch($url, $payload)->assertRedirect()->assertSessionHasNoErrors();
    expect($this->item->fresh()->confirmed_at)->toBeNull()
        ->and($this->item->fresh()->confirmed_by)->toBeNull()
        ->and($otherVote->fresh())->toBeNull();
});

test('vote controller writes clear confirmation whenever they change the outcome or vote set', function (string $operation): void {
    $otherVote = Vote::factory()->for($this->item)->positive()->create(['is_main' => $operation === 'demote duplicate']);
    ConfirmAgendaItems::execute($this->meeting, [$this->item->id], $this->editor);
    $client = asUser($this->editor);

    $response = match ($operation) {
        'store' => $client->post(route('votes.store'), ['agenda_item_id' => $this->item->id, 'decision' => 'positive']),
        'update' => $client->patch(route('votes.update', $this->vote), ['decision' => 'negative']),
        'delete' => $client->delete(route('votes.destroy', $otherVote)),
        'set main' => $client->post(route('votes.setMain', $otherVote)),
        'demote duplicate' => $client->patch(route('votes.update', $this->vote), ['is_main' => true]),
    };

    $response->assertRedirect()->assertSessionHasNoErrors();
    expect($this->item->refresh()->confirmed_at)->toBeNull()
        ->and($this->item->confirmed_by)->toBeNull();
    if ($operation === 'demote duplicate') {
        expect($otherVote->fresh()->is_main)->toBeFalse();
    }
})->with(['store', 'update', 'delete', 'set main', 'demote duplicate']);

test('resaving the same main vote through its controller keeps confirmation', function (): void {
    ConfirmAgendaItems::execute($this->meeting, [$this->item->id], $this->editor);

    asUser($this->editor)->post(route('votes.setMain', $this->vote))->assertRedirect()->assertSessionHasNoErrors();

    expect($this->item->fresh()->confirmed_by)->toBe($this->editor->id);
});

test('the people shown before confirming are the ones who get the messages', function (): void {
    [$recipient, $colleague] = User::factory()->count(2)->create()->all();
    addAgendaConfirmationRepresentative($recipient, $this->receiver);
    addAgendaConfirmationRepresentative($this->editor, $this->receiver);
    addAgendaConfirmationRepresentative($colleague, $this->origin);
    $this->meeting->tasks()->sole()->users()->sync([$this->editor->id, $colleague->id]);

    $preview = fn (): array => AgendaItemPresenter::confirmation($this->item->fresh(), app(MeetingCompletionService::class), $this->editor);
    $shown = $preview();

    expect(array_column($shown['passes_to'][0]['recipients'], 'id'))->toBe([$recipient->id])
        ->and(array_column($shown['completes_agenda']['recipients'], 'id'))->toContain($colleague->id)->not->toContain($this->editor->id);

    asUser($this->editor)->post(route('agendaItems.confirmation.store', $this->item))->assertRedirect();

    Notification::assertSentTo($recipient, AgendaItemsWaitingNotification::class);
    foreach ($shown['completes_agenda']['recipients'] as $person) {
        $user = User::query()->findOrFail($person['id']);
        expect(Notification::sent($user, TaskAutoCompletedNotification::class)->count() + Notification::sent($user, MeetingAgendaCompletedNotification::class)->count())->toBe(1);
    }

    asUser($this->editor)->delete(route('agendaItems.confirmation.destroy', $this->item));
    expect($preview()['passes_to'][0]['already_notified'])->toBeTrue();
});

test('the next body is named before the vote and withdrawn once the item is refused', function (?string $decision, bool $named): void {
    $this->vote->update(['decision' => $decision, 'student_vote' => null]);

    expect(array_column(app(PendingAgendaItems::class)->receiversIfAdopted($this->item->fresh()), 'id'))
        ->toBe($named ? [$this->receiver->id] : []);
})->with([[null, true], ['positive', true], ['negative', false], ['neutral', false]]);
