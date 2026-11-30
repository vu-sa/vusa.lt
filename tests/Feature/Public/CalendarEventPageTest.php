<?php

use App\Models\Calendar;
use App\Models\EventType;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::firstOrCreate(
        ['alias' => 'vusa'],
        [
            'shortname' => 'VU SA',
            'shortname_vu' => 'VU',
            'fullname' => 'Vilniaus universiteto Studentų atstovybė',
            'type' => 'pagrindinis',
        ]
    );
});

function calendarEventUrl(Calendar $calendar): string
{
    return route('calendar.show', [
        'subdomain' => 'www',
        'lang' => 'lt',
        'year' => $calendar->date->format('Y'),
        'permalink' => $calendar->getTranslation('permalink', 'lt'),
    ]);
}

test('the event type is eager loaded so the hero can label the event', function (): void {
    $eventType = EventType::factory()->create([
        'name' => ['lt' => 'Konferencija', 'en' => 'Conference'],
    ]);

    $event = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'event_type_id' => $eventType->id,
        'is_draft' => false,
    ]);

    $this->get(calendarEventUrl($event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('event.event_type.name', 'Konferencija'));
});

test('the registration URL reaches the page as cto_url', function (): void {
    $event = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => false,
        'cto_url' => ['lt' => 'https://vusa.lt/registracija', 'en' => 'https://vusa.lt/en/registration'],
    ]);

    $this->get(calendarEventUrl($event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('event.cto_url', 'https://vusa.lt/registracija'));
});

test('the hero style reaches the public event page', function (): void {
    $event = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => false,
        'hero_style' => 'split',
    ]);

    $this->get(calendarEventUrl($event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('event.hero_style', 'split'));
});

/**
 * The related list used to read from the whole calendar sorted newest-first, so it
 * surfaced whatever was furthest in the future rather than what is about to happen.
 */
test('the other events are the soonest upcoming ones', function (): void {
    $event = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => false,
        'date' => now()->addDay(),
    ]);

    $soon = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => false,
        'date' => now()->addDays(3),
    ]);

    $farOff = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => false,
        'date' => now()->addYear(),
    ]);

    $this->get(calendarEventUrl($event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('calendar.0.id', $soon->id)
            ->where('calendar.1.id', $farOff->id)
        );
});

test('past events fill the list only when little is coming up', function (): void {
    $event = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => false,
        'date' => now()->addDay(),
    ]);

    $recentlyPast = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => false,
        'date' => now()->subWeek(),
        'end_date' => null,
    ]);

    $this->get(calendarEventUrl($event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('calendar.0.id', $recentlyPast->id));
});

test('a draft event is never offered alongside another', function (): void {
    $event = Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => false,
        'date' => now()->addDay(),
    ]);

    Calendar::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_draft' => true,
        'date' => now()->addDays(2),
    ]);

    $this->get(calendarEventUrl($event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('calendar', []));
});
