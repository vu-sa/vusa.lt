<?php

use App\Models\Calendar;
use App\Models\ContentPart;
use App\Models\Tag;
use App\Models\Tenant;
use App\Services\ContentResolution\ResolutionContext;
use App\Services\ContentResolution\Resolvers\CalendarBlockResolver;
use App\Services\ContentResolution\Resolvers\EventListResolver;
use App\Support\LocalizedRouteSlugs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::main();
});

test('ongoing multi-day and earlier-today events count as upcoming everywhere while ended events are past', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-07-10 15:00:00', 'Europe/Vilnius'));

    try {
        $topic = Tag::factory()->create(['alias' => 'stovyklos-tema', 'is_topic' => true]);

        $ongoingCamp = Calendar::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_draft' => false,
            'date' => Carbon::parse('2026-07-08 10:00:00', 'Europe/Vilnius'),
            'end_date' => Carbon::parse('2026-07-12 18:00:00', 'Europe/Vilnius'),
        ]);

        $earlierToday = Calendar::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_draft' => false,
            'date' => Carbon::parse('2026-07-10 09:00:00', 'Europe/Vilnius'),
            'end_date' => null,
        ]);

        $yesterdayEnded = Calendar::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_draft' => false,
            'date' => Carbon::parse('2026-07-09 10:00:00', 'Europe/Vilnius'),
            'end_date' => Carbon::parse('2026-07-09 22:00:00', 'Europe/Vilnius'),
        ]);

        foreach ([$ongoingCamp, $earlierToday, $yesterdayEnded] as $event) {
            $event->tags()->attach($topic->id);
        }

        // 1. PublicPageController::calendarEventList (upcoming & past)
        $upcomingIds = collect(
            $this->get(LocalizedRouteSlugs::route('calendar.list', ['tab' => 'upcoming'], 'lt'))
                ->assertOk()
                ->viewData('page')['props']['events']['data']
        )->pluck('id')->all();

        expect($upcomingIds)->toContain($ongoingCamp->id, $earlierToday->id)
            ->not->toContain($yesterdayEnded->id);

        $pastIds = collect(
            $this->get(LocalizedRouteSlugs::route('calendar.list', ['tab' => 'past'], 'lt'))
                ->assertOk()
                ->viewData('page')['props']['events']['data']
        )->pluck('id')->all();

        expect($pastIds)->toContain($yesterdayEnded->id)
            ->not->toContain($ongoingCamp->id, $earlierToday->id);

        // 2. EventListResolver (upcoming mode)
        $part = ContentPart::factory()->make([
            'id' => 1,
            'type' => 'event-list',
            'options' => ['mode' => 'upcoming', 'tenantScope' => 'all', 'limit' => 12],
        ]);
        $resolved = app(EventListResolver::class)->resolve(
            collect([1 => $part]),
            new ResolutionContext($this->tenant, 'lt', 'www'),
        );
        $resolverIds = collect($resolved[1]['items'])->pluck('id')->all();

        expect($resolverIds)->toContain($ongoingCamp->id, $earlierToday->id)
            ->not->toContain($yesterdayEnded->id);

        // 3. CalendarBlockResolver
        $calendarPart = ContentPart::factory()->make([
            'id' => 2,
            'type' => 'calendar',
            'options' => ['tenantScope' => 'all', 'limit' => 10],
        ]);
        $calendarResolved = app(CalendarBlockResolver::class)->resolve(
            collect([2 => $calendarPart]),
            new ResolutionContext($this->tenant, 'lt', 'www'),
        );
        $calendarBlockIds = collect($calendarResolved[2]['items'])->pluck('id')->all();

        expect($calendarBlockIds)->toContain($ongoingCamp->id, $earlierToday->id)
            ->not->toContain($yesterdayEnded->id);

        // 4. TopicController::show
        $this->get(LocalizedRouteSlugs::route('topic', ['tag' => $topic->alias], 'lt'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events', 2)
                ->where('events.0.id', $ongoingCamp->id)
                ->where('events.1.id', $earlierToday->id)
            );
    } finally {
        Carbon::setTestNow();
    }
});
