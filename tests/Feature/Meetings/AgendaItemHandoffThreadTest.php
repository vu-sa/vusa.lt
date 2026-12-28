<?php

use App\Actions\Institutions\MergeInstitutions;
use App\Enums\AgendaItemTemplate;
use App\Enums\ResponsibilityPurpose;
use App\Enums\TenantType;
use App\Models\AgendaItemHandoff;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\CommentPostedNotification;
use App\Services\Meetings\PendingAgendaItemsPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    [$originTenant, $receiverTenant] = Tenant::query()->where('type', TenantType::Padalinys)->orderBy('id')->take(2)->get()->all();
    $this->origin = Institution::factory()->for($originTenant)->create();
    $this->receiver = Institution::factory()->for($receiverTenant)->create();
    $member = function (Institution $institution): User {
        $duty = Duty::factory()->for($institution)->create();
        grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
        $user = User::factory()->create();
        $user->duties()->attach($duty, ['start_date' => now()->subWeek()]);

        return $user;
    };
    $this->sender = $member($this->origin);
    $this->colleague = $member($this->receiver);
    $this->item = AgendaItem::factory()->for(Meeting::factory()->hasAttached($this->origin)->create(['start_time' => now()->subDay()]))->create([
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => ['full_name' => 'Žydrūnė Šimkūnaitė', 'position' => 'professor', 'procedure' => 'attestation'],
    ]);
    $this->handoff = AgendaItemHandoff::factory()->for($this->item, 'originItem')->for($this->receiver)->create(['notified_at' => now()]);
    $this->thread = ['commentableType' => 'agendaItemHandoff', 'commentableId' => $this->handoff->id];
});

test('the receiving body reads and answers the thread without getting into the original item', function (): void {
    $this->handoff->comment('Kada svarstysite?', attributes: ['user_id' => $this->sender->id]);
    $this->item->comment('Tik mums', attributes: ['user_id' => $this->sender->id]);

    asUser($this->colleague)->getJson(route('api.v1.admin.comments.index', $this->thread))
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.capabilities.topics', false);
    asUser($this->colleague)->postJson(route('api.v1.admin.comments.store', $this->thread), ['body' => '<p>Kitą savaitę</p>'])->assertCreated();

    expect($this->colleague->can('view', $this->item))->toBeFalse();
    asUser($this->colleague)->get(route('agendaItems.show', $this->item))->assertForbidden();
    asUser($this->colleague)->getJson(route('api.v1.admin.comments.index', ['commentableType' => 'agendaItem', 'commentableId' => $this->item->id]))->assertForbidden();
});

test('people outside both bodies cannot open the thread', function (): void {
    $outsider = User::factory()->create();

    asUser($outsider)->getJson(route('api.v1.admin.comments.index', $this->thread))->assertForbidden();
    asUser($outsider)->postJson(route('api.v1.admin.comments.store', $this->thread), ['body' => '<p>Labas</p>'])->assertForbidden();
    asUser($outsider)->get(route('agendaItemHandoffs.show', $this->handoff))->assertForbidden();
});

test('neither body can delete what the other wrote', function (): void {
    $comment = $this->handoff->comment('Klausimas', attributes: ['user_id' => $this->sender->id]);

    expect($this->colleague->can('delete', $comment))->toBeFalse()
        ->and($this->sender->can('delete', $comment))->toBeTrue();
});

test('a comment reaches the other body without naming the person considered', function (): void {
    Notification::fake();
    asUser($this->sender)->postJson(route('api.v1.admin.comments.store', $this->thread), ['body' => '<p>Kada svarstysite?</p>'])->assertCreated();

    Notification::assertNotSentTo($this->sender, CommentPostedNotification::class);
    Notification::assertSentTo($this->colleague, CommentPostedNotification::class, fn (CommentPostedNotification $notice): bool => ! str_contains((string) json_encode($notice->toArray($this->colleague), JSON_UNESCAPED_UNICODE), 'Šimkūnaitė')
        && $notice->url() === route('agendaItemHandoffs.show', $this->handoff->id));
});

test('its link takes each reader to the page they may open', function (): void {
    $link = route('agendaItemHandoffs.show', $this->handoff);
    $page = fn (AgendaItem $item): string => route('agendaItems.show', ['agendaItem' => $item->id, 'thread' => $this->handoff->id]);

    asUser($this->sender)->get($link)->assertRedirect($page($this->item));
    asUser($this->colleague)->get($link)->assertRedirect(route('institutions.pendingAgendaItems.show', ['institution' => $this->receiver->id, 'agendaItem' => $this->item->id, 'thread' => $this->handoff->id]));

    $listed = AgendaItem::factory()->for(Meeting::factory()->hasAttached($this->receiver)->create())->create();
    $this->handoff->update(['agenda_item_id' => $listed->id]);
    asUser($this->colleague)->get($link)->assertRedirect($page($listed));
});

test('both items carry the thread and its comment count', function (): void {
    $listed = AgendaItem::factory()->for(Meeting::factory()->hasAttached($this->receiver)->create())->create();
    $this->handoff->update(['agenda_item_id' => $listed->id]);
    $this->handoff->comment('Klausimas', attributes: ['user_id' => $this->sender->id]);
    $thread = ['id' => $this->handoff->id, 'comments_count' => 1];

    expect(PendingAgendaItemsPresenter::handoff($this->item, $this->sender)['to'][0]['thread'])->toBe($thread)
        ->and(PendingAgendaItemsPresenter::handoff($listed, $this->colleague)['from']['thread'])->toBe($thread);
});

test('merging the receiving bodies keeps both conversations', function (): void {
    $duplicate = Institution::factory()->for($this->receiver->tenant)->create();
    $other = AgendaItemHandoff::factory()->for($this->item, 'originItem')->for($duplicate)->create(['notified_at' => $this->handoff->notified_at]);
    $this->handoff->comment('Pirmas', attributes: ['user_id' => $this->sender->id]);
    $other->comment('Antras', attributes: ['user_id' => $this->sender->id]);

    MergeInstitutions::execute($this->receiver->id, [$duplicate->id], makeAdminUser());

    expect(AgendaItemHandoff::query()->sole()->comments()->count())->toBe(2);
});

test('taking the confirmation back keeps the conversation on the sender’s item', function (): void {
    $this->item->refresh()->clearConfirmation();

    $to = PendingAgendaItemsPresenter::handoff($this->item, $this->sender)['to'];

    expect($to)->toHaveCount(1)
        ->and($to[0]['status'])->toBe('revising')
        ->and($to[0]['thread']['id'])->toBe($this->handoff->id);
});
