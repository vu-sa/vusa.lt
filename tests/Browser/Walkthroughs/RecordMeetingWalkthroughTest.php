<?php

use App\Models\Pivots\AgendaItem;
use App\Models\User;
use Database\Seeders\DocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(fn () => $this->seed(DocsSeeder::class));

it('records yesterday\'s meeting and fills in its outcome on a phone', function (): void {
    $representative = User::query()->firstWhere('email', DocsSeeder::REPRESENTATIVE_EMAIL);
    $choose = fn (string $choice): string => '[data-slot=action-window-screen] [data-slot=action-choice-button]:has-text("'.$choice.'")';

    $page = loginAsAdmin($representative, '/mano/meetings', 390, 844);
    $page->click('button:has-text("Fiksuoti posėdį"):visible, button:has-text("Sukurti"):visible');
    waitForInertiaRender($page, $choose(DocsSeeder::COMMITTEE_INSTITUTION));
    walkthroughStep($page, 'record-meeting', 'choose-institution', 'Kuriai institucijai?');
    $page->click($choose(DocsSeeder::COMMITTEE_INSTITUTION));
    $page->click($choose('Gyvas posėdis'));

    waitForInertiaRender($page, $choose('Vakar'));
    walkthroughStep($page, 'record-meeting', 'choose-time', 'Vakar');
    $page->click($choose('Vakar'));
    waitForInertiaRender($page, $choose('Nurodyti tikslų laiką…'));
    $page->click('[data-slot=action-window-screen] [data-slot=action-choice-button] >> nth=0');

    $page->click($choose('Surašyti klausimus'));
    waitForInertiaRender($page, '[data-slot=agenda-items-editor] input');
    $page->page()->locator('[data-slot=agenda-items-editor] input >> nth=0')->fill('Skraidymo praktikos saugos taisyklės');
    walkthroughStep($page, 'record-meeting', 'write-agenda', 'Pridėti klausimą');
    $page->click('[data-slot=action-window-primary]');

    $page->assertSee('Ar viskas gerai?');
    walkthroughStep($page, 'record-meeting', 'confirm', 'Fiksuoti posėdį');
    $page->click('[data-slot=action-window-primary]');

    waitForInertiaRender($page, '[data-testid=agenda-item-type-voting]');
    walkthroughStep($page, 'record-meeting', 'choose-type', 'Klausimas su balsavimu');
    $page->click('[data-testid=agenda-item-type-voting]');

    waitForInertiaRender($page, '[data-testid=vote-decision-positive]');
    $page->click('[data-testid=vote-decision-positive]')->click('[data-testid=vote-student_vote-positive]');
    walkthroughStep($page, 'record-meeting', 'mark-outcome', 'Sprendimas');

    $page->script('new Promise(resolve => setTimeout(() => resolve(true), 2500))'); // Autosave.
    $page->refresh();
    waitForInertiaRender($page, '[data-slot=record-title]');
    walkthroughStep($page, 'record-meeting', 'finished', 'Darbotvarkė užpildyta');
    $page->assertNoJavaScriptErrors();

    $item = AgendaItem::query()->where('title->lt', 'Skraidymo praktikos saugos taisyklės')->sole();
    expect($item->outcomeVote()?->only('decision', 'student_vote'))->toBe(['decision' => 'positive', 'student_vote' => 'positive']);
});
