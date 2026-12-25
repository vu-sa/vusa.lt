<?php

use App\Models\Calendar;
use App\Models\Tenant;
use App\Support\LocalizedRouteSlugs;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::main();
});

test('draft calendar event 404s on its canonical URL', function (): void {
    $event = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => true,
        'date' => now()->addDays(5),
    ]);

    $this->get($event->publicUrl('lt'))->assertNotFound();

    $user = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    asUser($user)->get($event->publicUrl('lt'))->assertNotFound();
});

test('draft calendar event 404s on the /{id} redirect without revealing its title', function (): void {
    $event = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => true,
        'title' => ['lt' => 'Slaptas posėdis', 'en' => 'Secret meeting'],
        'permalink' => ['lt' => 'slaptas-posedis', 'en' => 'secret-meeting'],
        'date' => now()->addDays(5),
    ]);

    $response = $this->get(route('calendar.event', ['lang' => 'lt', 'calendar' => $event->id]));

    $response->assertNotFound();
    expect($response->headers->get('Location'))->toBeNull();
});

test('draft calendar event 404s on the legacy date URL', function (): void {
    $event = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => true,
        'title' => ['lt' => 'Juodraštinis renginys', 'en' => 'Draft event'],
        'date' => '2026-05-10 12:00:00',
    ]);

    $url = LocalizedRouteSlugs::route('calendar.event.legacy', [
        'year' => '2026',
        'month' => '05',
        'day' => '10',
        'slug' => Str::slug('Juodraštinis renginys'),
    ], 'lt');

    $this->get($url)->assertNotFound();
});

test('retired URL of an event moved back to draft 404s instead of redirecting', function (): void {
    $event = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => false,
        'permalink' => ['lt' => 'senas-renginys', 'en' => 'old-event'],
        'date' => '2026-06-15 10:00:00',
    ]);

    $retiredUrl = $event->publicUrl('lt');

    $event->update([
        'permalink' => ['lt' => 'naujas-renginys', 'en' => 'new-event'],
        'is_draft' => true,
    ]);

    $this->get($retiredUrl)->assertNotFound();
});

test('draft calendar event is excluded from the public ICS feed', function (): void {
    $published = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => false,
        'title' => ['lt' => 'Viešas renginys', 'en' => 'Public event'],
        'date' => now()->addDays(2),
    ]);

    $draft = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => true,
        'title' => ['lt' => 'Neviešas juodraštis', 'en' => 'Hidden draft'],
        'date' => now()->addDays(3),
    ]);

    $response = $this->get(route('calendar.ics', ['lang' => 'lt']));

    $response->assertOk();
    expect($response->getContent())
        ->toContain($published->getTranslation('title', 'lt'))
        ->not->toContain($draft->getTranslation('title', 'lt'));
});

test('published calendar event remains reachable on canonical and /{id} redirect', function (): void {
    $event = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => false,
        'date' => now()->addDays(4),
    ]);

    $this->get($event->publicUrl('lt'))->assertOk();
    $this->get(route('calendar.event', ['lang' => 'lt', 'calendar' => $event->id]))
        ->assertRedirect($event->publicUrl('lt'));
});
