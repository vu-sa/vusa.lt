<?php

use App\Enums\AgendaItemTemplate;
use App\Enums\CommentKind;
use App\Enums\MeetingType;
use App\Enums\NotificationType;
use App\Enums\SupportRequestVisibility;
use App\Events\CommentPosted;
use App\Listeners\NotifyUsersOfComment;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\NotificationDigestQueue;
use App\Models\Pivots\AgendaItem;
use App\Models\Reservation;
use App\Models\SupportRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\CommentPostedNotification;
use App\Services\Notifications\NotificationRecordAccess;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

pest()->use(RefreshDatabase::class);

/**
 * Attach a freshly-created user to the meeting's institution (via a duty), so
 * they belong to the comment audience that the notification pipeline targets.
 */
function audienceMember(Institution $institution): User
{
    $user = User::factory()->create(['notification_preferences' => []]);
    $user->duties()->attach(
        Duty::factory()->for($institution)->create(),
        ['start_date' => now()->subMonth(), 'end_date' => null],
    );

    return $user;
}

beforeEach(function (): void {
    Notification::fake();
    config(['queue.default' => 'sync']);

    $this->tenant = Tenant::query()->inRandomOrder()->first();
    $this->institution = Institution::factory()->for($this->tenant)->create();

    $this->meeting = Meeting::create([
        'title' => 'Notification meeting',
        'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i'),
        'type' => MeetingType::InPerson,
    ]);
    $this->meeting->institutions()->attach($this->institution->id);

    $this->agendaItem = AgendaItem::factory()->create(['meeting_id' => $this->meeting->id]);

    $this->author = audienceMember($this->institution);
    $this->rep = audienceMember($this->institution);
    $this->bystander = audienceMember($this->institution);
});

test('a mentioned user is notified', function (): void {
    $this->actingAs($this->author);
    $body = '<p>Hey <span data-id="'.$this->rep->id.'">@rep</span></p>';

    $this->agendaItem->comment($body);

    Notification::assertSentTo($this->rep, CommentPostedNotification::class);
});

test('an agenda-item root comment notifies the meeting audience (the fixed gap)', function (): void {
    $this->actingAs($this->author);

    $this->agendaItem->comment('<p>Anyone around?</p>');

    Notification::assertSentTo($this->rep, CommentPostedNotification::class);
    Notification::assertSentTo($this->bystander, CommentPostedNotification::class);
});

test('the comment author is never notified of their own comment', function (): void {
    $this->actingAs($this->author);

    $this->agendaItem->comment('<p>Anyone around?</p>');

    Notification::assertNotSentTo($this->author, CommentPostedNotification::class);
});

test('a reply notifies thread participants only, not the whole audience', function (): void {
    // The rep opens the thread (notifies the audience — reset afterwards so we
    // assert only on the reply's recipients).
    $this->actingAs($this->rep);
    $root = $this->agendaItem->comment('<p>Opening question</p>');
    $this->agendaItem->comment('<p>Extra context</p>', $root->id);

    Notification::fake();

    $this->actingAs($this->author);
    $this->agendaItem->comment('<p>My reply</p>', $root->id);

    // The root author (a thread participant) is notified…
    Notification::assertSentToTimes($this->rep, CommentPostedNotification::class, 1);
    // …but an audience member who never joined the thread is not, and neither is the replier.
    Notification::assertNotSentTo($this->bystander, CommentPostedNotification::class);
    Notification::assertNotSentTo($this->author, CommentPostedNotification::class);
});

test('agenda item mentions and replies skip people without current view access', function (): void {
    $outsider = User::factory()->create();
    $this->agendaItem->update(['is_private' => true]);
    $this->actingAs($outsider);
    $root = $this->agendaItem->comment('<p>Earlier question</p>');
    $this->actingAs($this->rep);
    $this->agendaItem->comment('<p>Earlier reply</p>', $root->id);
    Notification::fake();

    $this->actingAs($this->author);
    $this->agendaItem->comment('<p>New reply</p>', $root->id);
    Notification::assertNotSentTo($outsider, CommentPostedNotification::class);

    $this->agendaItem->comment('<p><span data-id="'.$outsider->id.'">@outsider</span> <span data-id="'.$this->rep->id.'">@rep</span></p>');
    Notification::assertNotSentTo($outsider, CommentPostedNotification::class);
    Notification::assertSentToTimes($this->rep, CommentPostedNotification::class, 2);
});

test('comment notifications use the generic title only for always-private templates', function (?AgendaItemTemplate $template, string $expectedTitle): void {
    app()->setLocale('lt');
    $this->agendaItem->update([
        'is_private' => true,
        'title' => ['lt' => 'Vidaus klausimas'],
        'template' => $template,
        'template_data' => $template === null ? null : ['full_name' => 'Vardenis Pavardenis'],
    ]);
    $this->actingAs($this->author);
    $this->agendaItem->comment('<p>Pasitarkime.</p>');

    Notification::assertSentTo(
        $this->rep,
        CommentPostedNotification::class,
        fn (CommentPostedNotification $notification): bool => $notification->object()['name'] === $expectedTitle,
    );
})->with([
    'always-private template' => [AgendaItemTemplate::StaffEvaluation, 'Uždaras klausimas'],
    'ordinary private item' => [null, 'Vidaus klausimas'],
]);

/**
 * The root audience is the curated pool and nothing else. It used to fall back to the
 * commentable's `users` relation when the pool was empty — for an institution or a duty,
 * everyone who ever held a seat there.
 */
test('a duty root comment reaches its current holders, not former ones', function (): void {
    $duty = Duty::factory()->for($this->institution)->create();

    $current = User::factory()->create(['notification_preferences' => []]);
    $current->duties()->attach($duty, ['start_date' => now()->subMonth(), 'end_date' => null]);

    $former = User::factory()->create(['notification_preferences' => []]);
    $former->duties()->attach($duty, ['start_date' => now()->subYears(3), 'end_date' => now()->subYears(2)]);

    $this->actingAs($this->author);
    $duty->comment('<p>Kas perima pareigas?</p>');

    Notification::assertSentTo($current, CommentPostedNotification::class);
    Notification::assertNotSentTo($former, CommentPostedNotification::class);
});

test('an institution with no current members notifies nobody, not its past members', function (): void {
    $empty = Institution::factory()->for($this->tenant)->create();
    $former = User::factory()->create(['notification_preferences' => []]);
    $former->duties()->attach(
        Duty::factory()->for($empty)->create(),
        ['start_date' => now()->subYears(3), 'end_date' => now()->subYears(2)],
    );

    $this->actingAs($this->author);
    $empty->comment('<p>Ar kas nors dar čia?</p>');

    Notification::assertNotSentTo($former, CommentPostedNotification::class);
});

test('duty mailboxes of the audience are not emailed, current or ended', function (): void {
    $endedDuty = Duty::factory()->for($this->institution)->create(['email' => 'old-role@vusa.lt']);
    $this->rep->duties()->attach($endedDuty, ['start_date' => now()->subYear(), 'end_date' => now()->subMonth()]);
    $this->actingAs($this->author);

    $this->agendaItem->comment('<p>Anyone around?</p>');

    Notification::assertSentTo($this->rep, CommentPostedNotification::class);
    Notification::assertNotSentTo($endedDuty, CommentPostedNotification::class);
    Notification::assertNotSentTo($this->rep->duties()->first(), CommentPostedNotification::class);
});

test('comment mail names the author once and quotes the posted content', function (bool $isMention, bool $isPoll, string $bodyText): void {
    app()->setLocale('lt');
    $this->author->update(['name' => 'Petras Komentatorius']);
    $this->actingAs($this->author);
    $body = '<p>Siūlau perkelti klausimą.</p>';
    if ($isMention) {
        $body .= '<p><span data-id="'.$this->rep->id.'">@kolega</span></p>';
    }

    $this->agendaItem->comment($body, attributes: ['kind' => $isPoll ? CommentKind::Poll : CommentKind::Comment]);

    Notification::assertSentTo($this->rep, CommentPostedNotification::class, function (CommentPostedNotification $notification) use ($bodyText): bool {
        $mail = $notification->toMail($this->rep);
        $markdown = new Markdown(view(), config('mail.markdown'));
        $html = html_entity_decode((string) $markdown->render($mail->markdown, $mail->data()));

        expect($notification->body($this->rep))->toBe('Petras Komentatorius '.$bodyText)
            ->and($notification->context($this->rep))->toBeEmpty()
            ->and($html)->toContain('Siūlau perkelti klausimą.')
            ->and(substr_count($html, 'Petras Komentatorius'))->toBe(1)
            ->and(substr_count($html, $bodyText))->toBe(1);

        return true;
    });
})->with([
    'comment' => [false, false, 'paliko komentarą'],
    'mention' => [true, false, 'paminėjo tave komentare'],
    'poll' => [false, true, 'pradėjo apklausą'],
]);

test('topic notifications cite the title in excerpts and digests', function (): void {
    $this->actingAs($this->author);

    $this->agendaItem->comment('<p>Let us discuss it.</p>', attributes: ['kind' => CommentKind::Topic, 'title' => 'Next meeting']);

    Notification::assertSentTo($this->rep, CommentPostedNotification::class, function (CommentPostedNotification $notification): bool {
        expect($notification->excerpt($this->rep))->toBe('Next meeting — Let us discuss it.')
            ->and($notification->digestLine($this->rep))->toContain('Next meeting');

        return true;
    });
});

test('topic reply notifications cite the root topic title', function (): void {
    $this->actingAs($this->rep);
    $root = $this->agendaItem->comment('<p>Opening question</p>', attributes: ['kind' => CommentKind::Topic, 'title' => 'Next meeting']);
    $this->actingAs($this->author);
    $parent = $this->agendaItem->comment('<p>First reply</p>', $root->id);
    Notification::fake();
    $this->actingAs($this->bystander);

    $this->agendaItem->comment('<p>Second reply</p>', $parent->id);

    Notification::assertSentTo($this->rep, CommentPostedNotification::class, function (CommentPostedNotification $notification): bool {
        expect($notification->excerpt($this->rep))->toBe('Next meeting — Second reply')
            ->and($notification->digestLine($this->rep))->toContain('Next meeting');

        return true;
    });
});

test('retrying a comment sends only the audience notification that failed to queue', function (): void {
    $this->actingAs($this->author);
    $listener = app(NotifyUsersOfComment::class);
    $body = '<p>Hey <span data-id="'.$this->rep->id.'">@rep</span></p>';
    $comment = Event::fakeFor(fn () => $this->agendaItem->comment($body), [CommentPosted::class]);

    $fail = true;
    $deliveries = [];
    Notification::shouldReceive('send')->andReturnUsing(function ($recipients, CommentPostedNotification $notice) use (&$fail, &$deliveries): void {
        foreach (is_iterable($recipients) ? $recipients : [$recipients] as $recipient) {
            if ($fail && $recipient->is($this->bystander)) {
                $fail = false;
                throw new RuntimeException('Queue unavailable');
            }

            $deliveries[] = [$recipient->id, $notice->type()];
        }
    });

    $event = new CommentPosted($comment);
    expect(fn () => $listener->handle($event))->toThrow(RuntimeException::class, 'Queue unavailable');
    $listener->handle($event);

    expect($deliveries)->toBe([
        [$this->rep->id, NotificationType::CommentMention],
        [$this->bystander->id, NotificationType::CommentActivity],
    ]);
});

test('mentions and replies on any record reach only people who may open it', function (string $record): void {
    $outsider = User::factory()->create(['notification_preferences' => []]);
    $commentable = match ($record) {
        'meeting' => $this->meeting,
        'support request' => SupportRequest::factory()->create(['created_by' => $this->author->id, 'visibility' => SupportRequestVisibility::Private]),
        'reservation' => tap(Reservation::factory()->create(), fn (Reservation $reservation) => $reservation->users()->attach($this->author)),
    };
    $this->actingAs($outsider);
    $root = $commentable->comment('<p>From before</p>');
    Notification::fake();

    $this->actingAs($this->author);
    $commentable->comment('<p><span data-id="'.$outsider->id.'">@outsider</span></p>');
    $commentable->comment('<p>Reply</p>', $root->id);

    Notification::assertNotSentTo($outsider, CommentPostedNotification::class);
})->with(['meeting', 'support request', 'reservation']);

test('erasing a comment removes its copies', function (): void {
    $this->actingAs($this->author);
    [$erased, $kept] = [$this->meeting->comment('<p>Withdrawn words</p>'), $this->meeting->comment('<p>Kept words</p>')];

    foreach ([$erased, $kept] as $comment) {
        $notification = new CommentPostedNotification(
            $comment->body, ['modelClass' => 'Meeting', 'name' => 'M', 'url' => '/m', 'id' => $this->meeting->id], ['modelClass' => 'User', 'name' => 'A'],
        )->forComment($comment);
        $this->rep->notifications()->create(['id' => Str::uuid(), 'type' => $notification::class, 'data' => $notification->toArray($this->rep)]);
        NotificationDigestQueue::create([
            'user_id' => $this->rep->id, 'notification_id' => Str::uuid(), 'notification_class' => $notification::class,
            'category' => 'comment', 'data' => $notification->toDigestItem($this->rep),
        ]);
    }

    $erased->erase();

    expect($this->rep->notifications()->get()->pluck('data.comment_id')->all())->toBe([(string) $kept->id])
        ->and(NotificationDigestQueue::query()->where('user_id', $this->rep->id)->get()->pluck('data.comment_id')->all())->toBe([(string) $kept->id]);
});

test('erasing a topic removes its title from notices of its replies', function (): void {
    $this->actingAs($this->author);
    $topic = $this->meeting->comment('<p>Opening</p>', attributes: ['kind' => CommentKind::Topic, 'title' => 'Withdrawn title']);
    $reply = $this->meeting->comment('<p>Reply</p>', $topic->id);
    $notification = new CommentPostedNotification(
        $reply->body, ['modelClass' => 'Meeting', 'name' => 'M', 'url' => '/m', 'id' => $this->meeting->id], ['modelClass' => 'User', 'name' => 'A'],
        topicTitle: 'Withdrawn title',
    )->forComment($reply);
    $this->rep->notifications()->create(['id' => Str::uuid(), 'type' => $notification::class, 'data' => $notification->toArray($this->rep)]);

    $topic->erase();

    expect($this->rep->notifications()->count())->toBe(0)
        ->and($notification->shouldSend($this->rep, 'database'))->toBeTrue()
        ->and($notification->excerpt($this->rep))->toBe('Reply');
});

test('a waiting comment is dropped once it is gone or the reader lost access', function (string $change): void {
    $this->actingAs($this->author);
    $comment = $this->meeting->comment('<p>Waiting</p>');
    $notification = new CommentPostedNotification(
        $comment->body, ['modelClass' => 'Meeting', 'name' => 'M', 'url' => '/m', 'id' => $this->meeting->id], ['modelClass' => 'User', 'name' => 'A'],
    )->forComment($comment);
    $item = NotificationDigestQueue::create([
        'user_id' => $this->rep->id, 'notification_id' => Str::uuid(), 'notification_class' => $notification::class,
        'category' => 'comment', 'data' => $notification->toDigestItem($this->rep),
    ]);
    $records = app(NotificationRecordAccess::class);

    expect($notification->shouldSend($this->rep, 'database'))->toBeTrue()
        ->and($records->withoutWithdrawnComments(collect([$item]), $this->rep))->toHaveCount(1);

    $reader = $this->rep;
    match ($change) {
        'erased' => $comment->forceFill(['erased_at' => now()])->save(),
        'record deleted' => $this->meeting->delete(),
        'no access' => $reader = User::factory()->create(),
    };

    expect($notification->shouldSend($reader, 'database'))->toBeFalse()
        ->and($records->withoutWithdrawnComments(collect([$item]), $reader))->toBeEmpty()
        ->and($item->fresh())->toBeNull();
})->with(['erased', 'record deleted', 'no access']);
