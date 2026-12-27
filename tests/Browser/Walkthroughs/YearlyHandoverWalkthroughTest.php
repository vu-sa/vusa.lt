<?php

use App\Models\Meeting;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Once;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\Support\Scenarios\ScenarioClock;
use Tests\Support\Scenarios\YearlyHandover;
use Tests\TestCase;

pest()->use(RefreshDatabase::class);

/*
 * The handover of tests/Feature/Scenarios/YearlyHandoverTest.php, seen by the people in it. The output is the
 * numbered screenshots, for someone to look at; the assertions only prove that each step was reached.
 * The browser keeps its own clock, so the story is built around today.
 */

beforeEach(function (): void {
    if (! getenv('WALKTHROUGH')) {
        $this->markTestSkipped('Set WALKTHROUGH=1 to take the walkthrough screenshots.');
    }
});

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

function walkthroughShot(PendingAwaitablePage|AwaitableWebpage $page, string $name): void
{
    // The shell scrolls inside itself, so a full-page shot needs a viewport as tall as the content.
    $width = (int) $page->script('window.innerWidth');
    $height = (int) $page->script('window.innerHeight');
    $page->resize($width, 1700);
    // Deferred props and enter transitions have settled by then; a screenshot of skeletons shows nothing.
    $page->script('new Promise(resolve => setTimeout(() => resolve(true), 1200))');
    @mkdir(base_path('tests/Browser/Screenshots/walkthroughs/handover'), 0755, true);
    $page->screenshot(fullPage: false, filename: "walkthroughs/handover/{$name}");
    $page->resize($width, $height);
}

it('takes a new rep from home to a filled-in agenda on a phone', function (): void {
    $story = handoverStory($this, -4);
    $meeting = Meeting::query()->latest('start_time')->firstOrFail();

    $page = loginAsAdmin($story->incoming, '/mano', 390, 844);
    waitForInertiaRender($page, '[data-slot=home-primary-section]');
    walkthroughShot($page, '1-new-rep-1-home');

    $page->navigate('/mano/institutions/'.$story->council->id);
    waitForInertiaRender($page, '[data-slot=record-title]');
    walkthroughShot($page, '1-new-rep-2-body');

    $page->navigate('/mano/meetings/'.$meeting->id);
    waitForInertiaRender($page, '[data-slot=agenda-item-row]');
    walkthroughShot($page, '1-new-rep-3-meeting');

    foreach ($meeting->agendaItems()->orderBy('order')->pluck('id') as $index => $itemId) {
        $page->navigate("/mano/agendaItems/{$itemId}");
        waitForInertiaRender($page, '[data-testid=record-next-action-change-type]');
        if ($index === 0) {
            walkthroughShot($page, '1-new-rep-4-agenda-item');
        }

        $page->click('[data-testid=record-next-action-change-type]');
        waitForInertiaRender($page, '[data-testid=agenda-item-type-informational]');
        if ($index === 0) {
            walkthroughShot($page, '1-new-rep-5-choose-type');
        }
        $page->click('[data-testid=agenda-item-type-informational]');
        waitForInertiaRender($page, '[data-testid=agenda-item-change-type]');
        $page->script('new Promise(resolve => setTimeout(() => resolve(true), 2500))'); // Autosave.
    }
    walkthroughShot($page, '1-new-rep-6-item-filled');

    $page->navigate('/mano');
    waitForInertiaRender($page, '[data-slot=home-primary-section]');
    walkthroughShot($page, '1-new-rep-7-home-after');

    $page->assertNoJavaScriptErrors();
    expect($meeting->tasks()->where('action_type', ActionType::AgendaCompletion)->sole()->completed_at)->not->toBeNull();
});

it('shows a leaving rep what is left after the term', function (): void {
    $story = handoverStory($this, -4);
    $oldMeeting = Meeting::query()->oldest('start_time')->firstOrFail();

    $page = loginAsAdmin($story->leaving, '/mano', 390, 844);
    waitForInertiaRender($page, '[data-slot=home-primary-section]');
    walkthroughShot($page, '2-leaving-rep-1-home');

    $page->navigate('/mano/institutions/'.$story->council->id);
    walkthroughShot($page, '2-leaving-rep-2-old-body');

    $page->navigate('/mano/meetings/'.$oldMeeting->id);
    walkthroughShot($page, '2-leaving-rep-3-old-meeting');
});

it('shows the coordinator the members around the handover', function (int $days, string $moment): void {
    $story = handoverStory($this, $days);

    $page = loginAsAdmin($story->coordinator, '/mano/institutions/'.$story->council->id, 1440, 900);
    waitForInertiaRender($page, '[data-slot=record-title]');
    walkthroughShot($page, "3-coordinator-{$moment}-body");

    $page->navigate('/mano/duties/'.$story->councilSeat->id);
    waitForInertiaRender($page, '[data-slot=record-title]');
    walkthroughShot($page, "3-coordinator-{$moment}-seat");

    $page->assertNoJavaScriptErrors();
})->with(['before' => [20, 'before'], 'after' => [-4, 'after']]);
