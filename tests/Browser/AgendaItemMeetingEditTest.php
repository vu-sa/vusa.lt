<?php

use App\Enums\AgendaItemType;
use App\Enums\TenantType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

it('edits an agenda item in a sheet from the meeting list', function (): void {
    $tenant = Tenant::query()->where('alias', 'vusa')->firstOrFail();
    $user = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $tenant);
    $meeting = Meeting::factory()->create();
    $meeting->institutions()->attach($user->duties()->first()->institution);
    $item = AgendaItem::factory()->for($meeting)->create(['title' => ['lt' => 'Senas klausimas'], 'type' => AgendaItemType::Informational]);

    $page = loginAsAdmin($user, '/mano/meetings/'.$meeting->id);
    $page->click('[data-slot="agenda-item-row"] [data-action="edit"]');
    $page->assertVisible('#agenda-item-title');
    $page->fill('#agenda-item-title', 'Naujas klausimas');
    $page->click('[data-slot="sheet-form-submit"], button[type="submit"]');
    $page->assertSee('Naujas klausimas')->assertPathIs('/mano/meetings/'.$meeting->id)->assertNoJavaScriptErrors();

    expect($item->fresh()->getTranslation('title', 'lt'))->toBe('Naujas klausimas');
});

it('records the type and votes of two items without leaving the meeting', function (): void {
    $tenant = Tenant::query()->where('type', TenantType::Padalinys)->firstOrFail();
    $user = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $tenant);
    $meeting = Meeting::factory()->hasAttached($user->duties()->first()->institution)->create(['start_time' => now()->subDay()]);
    [$first, $second] = AgendaItem::factory()->for($meeting)->count(2)->sequence(['order' => 1], ['order' => 2])->create(['type' => null])->all();
    $first->votes()->delete();
    $second->votes()->delete();

    $page = loginAsAdmin($user, '/mano/meetings/'.$meeting->id, 390);
    $row = '[data-slot="agenda-item-row-details"]';
    $record = function (string $studentVote) use ($page, $row): void {
        $page->click("{$row} [data-testid=\"agenda-item-type-voting\"]");
        $page->click("{$row} [data-testid=\"vote-decision-positive\"]");
        $page->click("{$row} [data-testid=\"vote-student_vote-{$studentVote}\"]");
    };
    // The first unfinished item is open already.
    $record('positive');
    $page->click("[data-testid=\"agenda-row-toggle-{$second->id}\"]");
    $record('negative');
    $page->assertSee(__('meetings.differs_from_student_vote'))
        ->assertPathIs('/mano/meetings/'.$meeting->id)
        ->assertNoJavaScriptErrors();

    expect($first->refresh()->votes()->sole())->decision->toBe('positive')->student_vote->toBe('positive')
        ->and($second->refresh()->votes()->sole())->decision->toBe('positive')->student_vote->toBe('negative');
});
