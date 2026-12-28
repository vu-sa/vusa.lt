<?php

use App\Enums\AgendaItemTemplate;
use App\Enums\TenantType;
use App\Models\AgendaItemHandoff;
use App\Models\InstitutionLink;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\Vote;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

it('takes an agenda item from one institution to the next', function (): void {
    [$facultyTenant, $centralTenant] = Tenant::query()->where('type', TenantType::Padalinys)->orderBy('id')->take(2)->get()->all();
    $sender = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $facultyTenant);
    $receiver = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $centralTenant);
    $faculty = $sender->duties()->first()->institution;
    $central = $receiver->duties()->first()->institution;
    InstitutionLink::factory()->create([
        'source_institution_id' => $central->id,
        'target_institution_id' => $faculty->id,
        'passes' => ['staff_evaluation' => ['position' => ['professor']]],
    ]);
    $item = AgendaItem::factory()->for(Meeting::factory()->hasAttached($faculty)->create(['start_time' => now()->subDay()]))->create([
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => ['full_name' => 'Minerva Makgonagal', 'position' => 'professor', 'procedure' => 'attestation', 'student_opinion' => 'Aiškios paskaitos'],
    ]);
    Vote::factory()->for($item)->create(['is_main' => true, 'decision' => 'positive', 'student_vote' => 'positive']);
    $next = Meeting::factory()->hasAttached($central)->create(['start_time' => now()->addWeek()]);

    $page = loginAsAdmin($sender, "/mano/agendaItems/{$item->id}");
    $page->click('[data-testid="agenda-item-confirm"]');
    $page->assertVisible('[data-testid="agenda-item-journey"] [data-step="to"]')->assertNoJavaScriptErrors();
    $handoff = AgendaItemHandoff::query()->sole();

    $page = loginAsAdmin($receiver, "/mano/agendaItemHandoffs/{$handoff->id}", 390);
    $page->assertPathIs("/mano/institutions/{$central->id}/pending-agenda-items/{$item->id}")
        ->assertSee('Aiškios paskaitos')
        ->assertVisible('[data-testid="agenda-item-journey"] [data-testid="composer-launcher"]')
        ->assertNoJavaScriptErrors();
    $page->click('[data-testid="composer-launcher"]');
    $page->page()->locator('[data-testid="agenda-item-journey"] [contenteditable="true"]')->fill('Svarstysime antradienį');
    $page->keys('[data-testid="agenda-item-journey"] [contenteditable="true"]', 'Control+Enter');
    $page->assertSeeIn('[data-testid="agenda-item-journey"]', 'Pokalbis · 1');

    $page->click('a[href*="action=add"]');
    $page->assertPathIs("/mano/meetings/{$next->id}");
    $page->click('[role="dialog"] button[type="submit"]');
    $page->assertNotPresent('[role="dialog"]')->assertNoJavaScriptErrors();

    $listed = $handoff->refresh()->agendaItem;
    expect($listed->meeting_id)->toBe($next->id);

    loginAsAdmin($sender, "/mano/agendaItems/{$item->id}")
        ->assertSeeIn('[data-testid="agenda-item-journey"] [data-step="to"]', __('pending_agenda.next_listed'));
});

it('keeps both texts when two people write different position fields', function (): void {
    $tenant = Tenant::query()->where('type', TenantType::Padalinys)->firstOrFail();
    $writer = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $tenant);
    $colleague = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $tenant);
    $meeting = Meeting::factory()->hasAttached([$writer->duties()->first()->institution, $colleague->duties()->first()->institution])->create(['start_time' => now()->subDay()]);
    $item = AgendaItem::factory()->for($meeting)->create([
        'template' => AgendaItemTemplate::StaffEvaluation,
        'template_data' => ['full_name' => 'Minerva Makgonagal', 'position' => 'professor', 'procedure' => 'attestation'],
    ]);
    $write = function ($page, string $field, string $text): void {
        $page->click("[data-testid=\"position-edit-{$field}\"]");
        $page->fill("#agenda-item-student_position-{$field}", $text);
        $page->click('[data-testid="position-done"]');
        $page->assertSeeIn("[data-field=\"{$field}\"]", $text)->assertNotPresent('[data-slot="save-status"] .bg-status-attention');
    };

    $first = loginAsAdmin($writer, "/mano/agendaItems/{$item->id}", 390);
    $second = loginAsAdmin($colleague, "/mano/agendaItems/{$item->id}");
    $write($second, 'student_grounds', 'Apklausa: 4,6 iš 5');
    $write($first, 'student_opinion', 'Aiškios paskaitos');

    $first->assertSeeIn('[data-testid="position-progress"]', '2 / 4')->assertNoJavaScriptErrors();
    expect($item->refresh()->template_data)->toMatchArray(['student_grounds' => 'Apklausa: 4,6 iš 5', 'student_opinion' => 'Aiškios paskaitos']);
});
