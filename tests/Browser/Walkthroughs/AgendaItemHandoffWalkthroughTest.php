<?php

use App\Enums\AgendaItemTemplate;
use App\Enums\TenantType;
use App\Models\AgendaItemHandoff;
use App\Models\Institution;
use App\Models\InstitutionLink;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

pest()->use(RefreshDatabase::class);

/*
 * docs/darbu-eigos/perduotas-klausimas.md played on the real screens. The Storybook process
 * Admin/Processes/Agenda item handoff shows the same steps with made-up data.
 */

/** @return array{0: User, 1: Institution} */
function handoffRepresentative(Tenant $tenant, string $name, string $institutionName): array
{
    $user = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $tenant);
    $user->update(['name' => $name, 'email' => Str::slug($name, '.').'@hogvartsas.test', 'profile_photo_path' => null]);
    $duty = $user->duties()->first();
    $duty->update(['name' => ['lt' => 'Studentų atstovas (-ė)', 'en' => 'Student representative'], 'email' => null]);
    $institution = $duty->institution;
    $institution->update(['name' => ['lt' => $institutionName, 'en' => $institutionName], 'short_name' => ['lt' => '', 'en' => ''], 'description' => ['lt' => '', 'en' => '']]);

    return [$user, $institution];
}

it('passes an agenda item on and brings its outcome back', function (): void {
    [$facultyTenant, $centralTenant] = Tenant::query()->where('type', TenantType::Padalinys)->orderBy('id')->take(2)->get()->all();
    [$sender, $faculty] = handoffRepresentative($facultyTenant, 'Luna Geranorė', 'Eliksyrų fakulteto komisija');
    [$receiver, $central] = handoffRepresentative($centralTenant, 'Nevilis Nevėkšla', 'Hogvartso centrinė komisija');
    $admin = makeTenantUserWithRole(ResponsibilitySeeder::FULL_ADMIN, $centralTenant);
    InstitutionLink::factory()->create(['source_institution_id' => $central->id, 'target_institution_id' => $faculty->id]);
    $item = AgendaItem::factory()->for(Meeting::factory()->hasAttached($faculty)->create(['start_time' => now()->subDay()->setTime(14, 0)]))->create([
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => ['full_name' => 'Minerva Makgonagal', 'position' => 'professor', 'procedure' => 'attestation', 'student_opinion' => 'Aiškios paskaitos'],
    ]);
    Vote::factory()->for($item)->create(['is_main' => true, 'decision' => 'positive', 'student_vote' => 'positive']);

    $page = loginAsAdmin($admin, "/mano/institutions/{$central->id}?tab=related", 1100, 760);
    waitForInertiaRender($page, '[data-testid=relationship-row]');
    $page->click('[data-testid=relationship-row] [data-slot=dropdown-menu-trigger]');
    $page->click('[role=menuitem]:has-text("Redaguoti")');
    // Without it the faculty would see that the item was considered, but not how it ended.
    $page->click('[data-slot=sheet-form] label:has-text("Abipusis ryšys")');
    $page->click('[data-testid=relationship-passes-staff_evaluation]');
    $page->click('[data-testid=relationship-passes] fieldset button >> nth=0');
    walkthroughStep($page, 'agenda-item-handoff', 'relationship-set-up', 'Perduodami klausimai');
    $page->click('[data-slot=sheet-form-save]');
    $page->assertNotPresent('[data-slot=sheet-form]')->assertNoJavaScriptErrors();

    $page = loginAsAdmin($sender, "/mano/agendaItems/{$item->id}", 1100, 760);
    walkthroughStep($page, 'agenda-item-handoff', 'accepted-at-the-faculty', 'Perduoti');
    $page->click('[data-testid=agenda-item-confirm]');
    $page->assertVisible('[data-testid=agenda-item-journey] [data-step=to]');
    walkthroughStep($page, 'agenda-item-handoff', 'confirmed-at-the-faculty', 'Klausimo kelias');
    $page->assertNoJavaScriptErrors();
    $handoff = AgendaItemHandoff::query()->sole();

    $page = loginAsAdmin($receiver, '/mano/notifications', 390, 844);
    walkthroughStep($page, 'agenda-item-handoff', 'notification', 'Laukia svarstymo');
    $page->navigate("/mano/institutions/{$central->id}");
    waitForInertiaRender($page, '[data-slot=record-title]');
    walkthroughStep($page, 'agenda-item-handoff', 'waiting', 'Laukia svarstymo');

    $page->navigate("/mano/agendaItemHandoffs/{$handoff->id}");
    $page->assertPathIs("/mano/institutions/{$central->id}/pending-agenda-items/{$item->id}");
    waitForInertiaRender($page, '[data-testid=agenda-item-journey] [data-testid=composer-launcher]');
    $page->click('[data-testid=composer-launcher]');
    $page->page()->locator('[data-testid=agenda-item-journey] [contenteditable=true]')->fill('Svarstysime antradienį');
    $page->keys('[data-testid=agenda-item-journey] [contenteditable=true]', 'Control+Enter');
    $page->assertSeeIn('[data-testid=agenda-item-journey]', 'Pokalbis · 1');
    walkthroughStep($page, 'agenda-item-handoff', 'conversation', 'Pokalbis');

    $page->click('button:has-text("Fiksuoti posėdį"):visible');
    $choose = fn (string $choice) => $page->click('[data-slot=action-window-screen] [data-slot=action-choice-button]:has-text("'.$choice.'")');
    $choose('Gyvas posėdis');
    $choose('Šiandien');
    waitForInertiaRender($page, '[data-slot=action-choice-button]:has-text("Nurodyti tikslų laiką…")');
    $page->click('[data-slot=action-window-screen] [data-slot=action-choice-button] >> nth=0');
    $page->assertValue('[data-slot=action-window-screen] input >> nth=0', 'Minerva Makgonagal');
    walkthroughStep($page, 'agenda-item-handoff', 'suggested-in-a-new-meeting', 'Toliau');
    $page->click('[data-slot=action-window-screen] button:has-text("Toliau")');
    $page->click('[data-slot=action-window-screen] button:has-text("Fiksuoti posėdį")');
    $page->assertNotPresent('[data-slot=action-window-screen]')->assertNoJavaScriptErrors();

    $listed = $handoff->refresh()->agendaItem;
    expect($listed)->not->toBeNull();
    $page->navigate("/mano/agendaItems/{$listed->id}");
    waitForInertiaRender($page, '[data-testid=agenda-item-journey] [data-step=from]');
    walkthroughStep($page, 'agenda-item-handoff', 'linked-item', 'Klausimo kelias');

    Vote::query()->updateOrCreate(['agenda_item_id' => $listed->id, 'is_main' => true], ['decision' => 'positive', 'student_vote' => 'positive']);
    $page = loginAsAdmin($sender, "/mano/agendaItems/{$item->id}", 1100, 760);
    $page->assertSeeIn('[data-testid=agenda-item-journey] [data-step=to]', 'Priimtas');
    walkthroughStep($page, 'agenda-item-handoff', 'outcome-comes-back', 'Priimtas');
    $page->assertNoJavaScriptErrors();
});
