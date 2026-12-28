<?php

use App\Actions\Meetings\ConfirmAgendaItems;
use App\Actions\Meetings\NotifyWaitingAgendaItems;
use App\Enums\EmailDelivery;
use App\Enums\NotificationType;
use App\Enums\ResponsibilityPurpose;
use App\Models\AgendaItemHandoff;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionLink;
use App\Models\InstitutionSecretary;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use App\Notifications\AgendaItemsWaitingNotification;
use App\Services\Notifications\NotificationAudience;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(now()->setDate(2032, 8, 15)->setTime(12, 0));
    $tenant = Tenant::query()->firstOrFail();
    $this->receiver = Institution::factory()->for($tenant)->create();
    $this->origin = Institution::factory()->for($tenant)->create(['name' => ['lt' => 'VU MIF PAK', 'en' => 'VU MIF committee']]);
    InstitutionLink::factory()->create([
        'source_institution_id' => $this->receiver->id,
        'target_institution_id' => $this->origin->id,
        'passes' => ['staff_evaluation' => []],
    ]);
});

/** @return Collection<int, AgendaItem> */
function makeWaitingNoticeItems(Institution $origin, int $count): Collection
{
    $meeting = Meeting::factory()->hasAttached($origin)->create(['start_time' => now()->subDay()]);
    $items = AgendaItem::factory()->count($count)->for($meeting)->create([
        'template' => 'staff_evaluation',
        'template_data' => [
            'full_name' => 'Žydrūnė Šimkūnaitė',
            'position' => 'professor',
            'procedure' => 'attestation',
            'student_grounds' => 'Privatūs argumentai',
        ],
    ]);
    foreach ($items as $item) {
        Vote::factory()->positive()->for($item)->create();
    }

    return $items;
}

function makeWaitingNoticeRepresentative(Institution $receiver): User
{
    $duty = Duty::factory()->for($receiver)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);

    return User::factory()->hasAttached($duty, ['start_date' => now()->subDay()])->create();
}

test('sends one grouped notice to the current secretary immediately after confirmation', function (): void {
    Notification::fake();
    $items = makeWaitingNoticeItems($this->origin, 2);
    $representative = makeWaitingNoticeRepresentative($this->receiver);
    $secretary = User::factory()->create();
    $term = Cadence::factory()->forYear(now()->year)->for($this->receiver)->create();
    InstitutionSecretary::create(['institution_id' => $this->receiver->id, 'cadence_id' => $term->id, 'user_id' => $secretary->id]);

    $this->artisan('agenda-items:notify-waiting')->assertSuccessful();

    Notification::assertNothingSent();
    expect(AgendaItemHandoff::query()->count())->toBe(0);

    ConfirmAgendaItems::execute($items->first()->meeting, $items->modelKeys(), User::factory()->create());
    Notification::assertSentToTimes($secretary, AgendaItemsWaitingNotification::class, 1);
    $this->artisan('agenda-items:notify-waiting')->assertSuccessful();

    Notification::assertSentToTimes($secretary, AgendaItemsWaitingNotification::class, 1);
    Notification::assertNotSentTo($representative, AgendaItemsWaitingNotification::class);
    $notice = Notification::sent($secretary, AgendaItemsWaitingNotification::class)->sole();
    app()->setLocale('lt');
    expect($notice->title($secretary))->toBe('VU MIF PAK perdavė 2 klausimus')
        ->and(AgendaItemHandoff::query()->whereNotNull('notified_at')->count())->toBe(2);

    $audience = app(NotificationAudience::class);
    expect($audience->canReceive($secretary, NotificationType::AgendaItemsWaiting))->toBeTrue()
        ->and($audience->canReceive($representative, NotificationType::AgendaItemsWaiting))->toBeFalse();
});

test('leaves items unmarked without recipients and sends to current representatives when no secretary is appointed', function (): void {
    Notification::fake();
    $item = makeWaitingNoticeItems($this->origin, 1)->sole();
    $actor = User::factory()->create();
    ConfirmAgendaItems::execute($item->meeting, [$item->id], $actor);
    $this->artisan('agenda-items:notify-waiting')->assertSuccessful();

    expect(AgendaItemHandoff::query()->count())->toBe(0);
    $representative = makeWaitingNoticeRepresentative($this->receiver);
    $actor->duties()->attach($representative->current_duties()->sole(), ['start_date' => now()->subDay()]);
    $this->artisan('agenda-items:notify-waiting')->assertSuccessful();

    Notification::assertSentToTimes($representative, AgendaItemsWaitingNotification::class, 1);
    Notification::assertNotSentTo($actor, AgendaItemsWaitingNotification::class);
    expect(AgendaItemHandoff::query()->sole()->notified_at)->not->toBeNull()
        ->and(app(NotificationAudience::class)->canReceive($representative, NotificationType::AgendaItemsWaiting))->toBeTrue();
});

test('a notice about one item leads to its page, and one about several to the list', function (int $count): void {
    Notification::fake();
    $items = makeWaitingNoticeItems($this->origin, $count);
    $representative = makeWaitingNoticeRepresentative($this->receiver);
    ConfirmAgendaItems::execute($items->first()->meeting, $items->modelKeys(), User::factory()->create());

    expect(Notification::sent($representative, AgendaItemsWaitingNotification::class)->sole()->url())->toBe($count === 1
        ? route('institutions.pendingAgendaItems.show', [$this->receiver, $items->sole()])
        : route('institutions.show', $this->receiver));
})->with([1, 2]);

test('every notice rendering omits the candidate and respects the email preference without push', function (string $locale, int $count, string $text): void {
    app()->setLocale($locale);
    $notice = new AgendaItemsWaitingNotification($this->receiver, $this->origin, $count);
    $user = User::factory()->make(['notification_preferences' => []]);
    $type = NotificationType::AgendaItemsWaiting;

    expect($type->defaultEmail())->toBe(EmailDelivery::Digest)
        ->and($notice->via($user))->toBe(['database', 'broadcast']);

    foreach ([$notice->toArray($user), $notice->toBroadcast($user)->data, (string) $notice->toMail($user)->render(), $notice->toDigestItem($user), serialize($notice)] as $rendering) {
        $encoded = is_string($rendering) ? $rendering : json_encode($rendering, JSON_UNESCAPED_UNICODE);
        expect($encoded)->not->toContain('Žydrūnė Šimkūnaitė', 'professor', 'Privatūs argumentai');
    }

    expect($notice->title($user))->toBe($text)
        ->and($notice->body($user))->toContain($this->receiver->getTranslation('name', $locale))
        ->and($notice->url())->toBe(route('institutions.show', $this->receiver));
    $user->notification_preferences = ['types' => [$type->value => ['email' => 'immediate', 'push' => true]]];
    expect($notice->via($user))->toContain('mail')->not->toContain(WebPushChannel::class);
    $user->notification_preferences = ['types' => [$type->value => ['email' => 'off']]];
    expect($notice->via($user))->not->toContain('mail');
})->with([
    'LT singular' => ['lt', 1, 'VU MIF PAK perdavė 1 klausimą'],
    'LT plural' => ['lt', 5, 'VU MIF PAK perdavė 5 klausimus'],
    'LT genitive' => ['lt', 11, 'VU MIF PAK perdavė 11 klausimų'],
    'English' => ['en', 2, 'VU MIF committee passed on 2 items'],
]);

test('a failed queue dispatch leaves the waiting item eligible for the next sweep', function (): void {
    Notification::fake();
    $item = makeWaitingNoticeItems($this->origin, 1)->sole();
    ConfirmAgendaItems::execute($item->meeting, [$item->id], User::factory()->create());
    $rep = makeWaitingNoticeRepresentative($this->receiver);

    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('Queue unavailable'));
    $notify = app(NotifyWaitingAgendaItems::class);
    expect(fn () => $notify->execute())->toThrow(RuntimeException::class, 'Queue unavailable')
        ->and(AgendaItemHandoff::query()->whereNotNull('notified_at')->exists())->toBeFalse();

    Notification::fake();
    expect($notify->execute())->toBe(1);
    Notification::assertSentToTimes($rep, AgendaItemsWaitingNotification::class, 1);
});
