<?php

use App\Models\Meeting;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Once;
use Tests\Support\Scenarios\ScenarioClock;
use Tests\Support\Scenarios\YearlyHandover;
use Tests\TestCase;

pest()->use(RefreshDatabase::class);

/*
 * docs/darbu-eigos/pareigu-perdavimas.md played on the real screens, with the people of
 * tests/Feature/Scenarios/YearlyHandoverTest.php, which checks the rules over time.
 * The browser keeps its own clock, so the story is built around today.
 */

/** Plays the story up to now, with the handover `$days` from today and a meeting recorded in each term that has begun. */
function handoverStory(TestCase $test, int $days): YearlyHandover
{
    $clock = new ScenarioClock($test);
    $handover = today()->addDays($days);
    $now = now();

    $clock->jumpTo($handover->copy()->subDays(45)->min($now)->setTime(8, 0));
    $story = new YearlyHandover($handover);
    foreach ($story->nextTermSeats() as [$user, $duty]) {
        asUser($story->coordinator)->post(route('dutiables.store'), $story->nextTermPayload($user, $duty))->assertSessionHasNoErrors();
    }

    $meetingDays = array_filter([$handover->copy()->subDays(3), $handover->copy()->addDays(2)], fn ($day): bool => $day->lt($now->copy()->startOfDay()));
    foreach ($meetingDays as $day) {
        $clock->jumpTo($day->copy()->setTime(17, 0));
        asUser($story->coordinator->fresh())->post(route('meetings.store'), $story->meetingPayload($story->council, $day->copy()->setTime(15, 0)))
            ->assertSessionHasNoErrors();
    }

    if ($handover->lte($now)) {
        $clock->jumpTo($handover->copy()->setTime(8, 59));
        $clock->advanceTo($handover->copy()->setTime(12, 0), ['access-change-notices']);
    }

    $test->travelBack();
    ScenarioClock::startFreshRequest();
    // The browser's requests are answered in this same process.
    Event::listen(RequestHandled::class, fn () => Once::flush());

    return $story;
}

it('hands a duty over in the wizard', function (): void {
    $story = new YearlyHandover(today()->addDays(20));

    $page = loginAsAdmin($story->coordinator, '/mano/duties-update-users', 1100, 760);
    waitForInertiaRender($page, '[data-slot=duty-wizard-page]');
    walkthroughStep($page, 'yearly-handover', 'choose-duty', 'Pareigybių atnaujinimas');
    $page->click('button:has-text("Skraidymo studijų programos komitetas")');
    $page->click('button:has-text("Studentų atstovas")');

    $page->click('[data-testid=wizard-shared-dates] button[data-slot=button]');
    $page->fill('#add-start-all', $story->handover->toDateString());
    $page->keys('#add-start-all', 'Enter');
    $page->assertValue('#add-end-all', $story->nextLastDay());
    $page->click('[data-testid=wizard-shared-dates] button[data-slot=button]');
    walkthroughStep($page, 'yearly-handover', 'set-dates', 'Keisti datas');

    $leaving = "[data-slot=wizard-holder][data-user=\"{$story->leavingCommittee->id}\"]";
    $page->click("{$leaving} button:has-text(\"Perduoti\")");
    $page->fill("{$leaving} [data-testid=holder-handover] input", 'Džinė');
    $page->assertSeeIn("{$leaving} [role=listbox]", 'Džinė Vizli');
    walkthroughStep($page, 'yearly-handover', 'hand-over', 'Kas perima?');
    $page->click("{$leaving} [role=option]:has-text(\"Džinė Vizli\")");
    $page->assertVisible("{$leaving} [data-testid=holder-successor]");

    $page->click('[data-testid=duty-wizard-bar] button:has-text("Toliau")');
    $page->assertVisible('[data-testid=review-handovers]');
    walkthroughStep($page, 'yearly-handover', 'confirm', 'Patvirtinti');
    $page->click('[data-testid=duty-wizard-bar] button:has-text("Patvirtinti")');

    waitForInertiaRender($page, '[data-slot=record-title]');
    walkthroughStep($page, 'yearly-handover', 'upcoming-member', 'Būsimi nariai');
    $page->assertNoJavaScriptErrors();

    $term = $story->incomingCommittee->duties()->sole()->pivot;
    expect($term->start_date->toDateString())->toBe($story->handover->toDateString())
        ->and($term->end_date->toDateString())->toBe($story->nextLastDay());
});

it('takes a new rep from home to a filled-in agenda on a phone', function (): void {
    $story = handoverStory($this, -4);
    $meeting = Meeting::query()->latest('start_time')->firstOrFail();

    // The test server cannot serve the default photo, whose file name has spaces.
    $story->incoming->setAppearance(['hero_photo' => 'community:members']);

    $page = loginAsAdmin($story->incoming, '/mano', 390, 844);
    waitForInertiaRender($page, '[data-slot=home-primary-section]');
    walkthroughStep($page, 'yearly-handover', 'first-task', 'Tavo užduotys');

    foreach ($meeting->agendaItems()->orderBy('order')->pluck('id') as $index => $itemId) {
        $page->navigate("/mano/agendaItems/{$itemId}");
        waitForInertiaRender($page, '[data-testid=agenda-item-type-informational]');
        if ($index === 0) {
            walkthroughStep($page, 'yearly-handover', 'fill-agenda', 'Klausimo tipas');
        }
        $page->click('[data-testid=agenda-item-type-informational]');
        waitForInertiaRender($page, '[data-testid=agenda-item-change-type]');
        $page->script('new Promise(resolve => setTimeout(() => resolve(true), 2500))'); // Autosave.
    }

    $page->assertNoJavaScriptErrors();
    expect($meeting->tasks()->where('action_type', ActionType::AgendaCompletion)->sole()->completed_at)->not->toBeNull();
});

it('leaves a former rep the meetings of their term', function (): void {
    $story = handoverStory($this, -4);
    $oldMeeting = Meeting::query()->oldest('start_time')->firstOrFail();

    $page = loginAsAdmin($story->leaving, '/mano/meetings/'.$oldMeeting->id, 390, 844);
    waitForInertiaRender($page, '[data-slot=agenda-item-row]');
    walkthroughStep($page, 'yearly-handover', 'former-member', 'Darbotvarkė');
    $page->assertNoJavaScriptErrors();
});
