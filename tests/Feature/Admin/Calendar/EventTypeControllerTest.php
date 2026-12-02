<?php

use App\Models\Calendar;
use App\Models\EventType;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->globalCoordinator = makeTenantUserWithRole('Centrinio biuro komunikacijos koordinatorius', $this->tenant);

    $this->eventType = EventType::factory()->create([
        'name' => ['lt' => 'Testinis tipas', 'en' => 'Test type'],
        'slug' => 'testinis-tipas',
    ]);
});

describe('unauthorized access', function (): void {
    test('cannot access index page', function (): void {
        asUser($this->user)
            ->get(route('eventTypes.index'))
            ->assertStatus(403);
    });

    test('cannot store event type', function (): void {
        asUser($this->user)
            ->post(route('eventTypes.store'), [
                'name' => ['lt' => 'Naujas', 'en' => 'New'],
                'slug' => 'naujas',
            ])
            ->assertStatus(403);
    });

    test('cannot update event type', function (): void {
        asUser($this->user)
            ->patch(route('eventTypes.update', $this->eventType), [
                'name' => ['lt' => 'Pakeista', 'en' => 'Changed'],
                'slug' => 'testinis-tipas',
            ])
            ->assertStatus(403);
    });

    test('cannot delete event type', function (): void {
        asUser($this->user)
            ->delete(route('eventTypes.destroy', $this->eventType))
            ->assertStatus(403);
    });

    test('cannot reorder event types', function (): void {
        asUser($this->user)
            ->post(route('eventTypes.reorder'), [
                'event_types' => [['id' => $this->eventType->id, 'sort_order' => 0]],
            ])
            ->assertStatus(403);
    });
});

describe('authorized access', function (): void {
    test('can access index page', function (): void {
        asUserWithInertia($this->globalCoordinator)
            ->get(route('eventTypes.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Calendar/IndexEventType')
                ->where('abilities.update', true)
                ->where('abilities.delete', true)
                ->where('abilities.restore', true)
                ->has('eventTypes')
                ->has('allEventTypes')
                ->has('filters')
                ->has('sorting')
            );
    });

    test('can store event type with valid data', function (): void {
        $response = asUser($this->globalCoordinator)->post(route('eventTypes.store'), [
            'name' => ['lt' => 'Diskusija', 'en' => 'Discussion'],
            'slug' => 'diskusija',
            'is_active' => true,
            'sort_order' => 5,
        ]);

        $response->assertStatus(302)
            ->assertRedirect(route('eventTypes.index'))
            ->assertSessionHas('success');

        $created = EventType::query()->where('slug', 'diskusija')->first();
        expect($created)->not->toBeNull()
            ->and($created->getTranslation('name', 'lt'))->toBe('Diskusija')
            ->and($created->getTranslation('name', 'en'))->toBe('Discussion');
    });

    test('cannot store event type with invalid data', function (): void {
        asUser($this->globalCoordinator)
            ->post(route('eventTypes.store'), [
                'name' => ['lt' => '', 'en' => ''],
                'slug' => '',
            ])
            ->assertStatus(302)
            ->assertSessionHasErrors(['name.lt', 'name.en', 'slug']);
    });

    test('rejects a duplicate slug', function (): void {
        asUser($this->globalCoordinator)
            ->post(route('eventTypes.store'), [
                'name' => ['lt' => 'Kitas', 'en' => 'Other'],
                'slug' => 'testinis-tipas',
            ])
            ->assertStatus(302)
            ->assertSessionHasErrors('slug');
    });

    test('can update event type with valid data', function (): void {
        asUser($this->globalCoordinator)
            ->patch(route('eventTypes.update', $this->eventType), [
                'name' => ['lt' => 'Atnaujintas', 'en' => 'Updated'],
                'slug' => 'testinis-tipas',
                'is_active' => false,
                'sort_order' => 9,
            ])
            ->assertStatus(302)
            ->assertRedirect(route('eventTypes.index'))
            ->assertSessionHas('success');

        $updated = $this->eventType->fresh();
        expect($updated->getTranslation('name', 'lt'))->toBe('Atnaujintas')
            ->and($updated->is_active)->toBeFalse()
            ->and($updated->sort_order)->toBe(9);
    });

    test('can delete an event type not in use', function (): void {
        asUser($this->globalCoordinator)
            ->delete(route('eventTypes.destroy', $this->eventType))
            ->assertStatus(302)
            ->assertRedirect(route('eventTypes.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('event_types', ['id' => $this->eventType->id]);
    });

    test('force-delete is refused while a calendar event still references the type', function (): void {
        // No scoped role is seeded with `eventTypes.forceDelete.*` (categories follow the same
        // pattern) — comprehensive coverage genuinely needs the super-admin role here.
        $admin = makeAdminUser($this->tenant);

        Calendar::factory()->for($this->tenant)->create(['event_type_id' => $this->eventType->id]);
        $this->eventType->delete();

        asUser($admin)
            ->delete(route('eventTypes.forceDelete', $this->eventType))
            ->assertStatus(302)
            ->assertSessionHas('error');

        $this->assertSoftDeleted('event_types', ['id' => $this->eventType->id]);
    });

    test('can restore a soft-deleted event type', function (): void {
        $this->eventType->delete();
        $this->assertSoftDeleted('event_types', ['id' => $this->eventType->id]);

        asUser($this->globalCoordinator)
            ->patch(route('eventTypes.restore', $this->eventType))
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertNotSoftDeleted('event_types', ['id' => $this->eventType->id]);
    });

    test('can force-delete an event type not in use', function (): void {
        $admin = makeAdminUser($this->tenant);
        $this->eventType->delete();

        asUser($admin)
            ->from(route('eventTypes.index'))
            ->delete(route('eventTypes.forceDelete', $this->eventType))
            ->assertStatus(302)
            ->assertRedirect(route('eventTypes.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('event_types', ['id' => $this->eventType->id]);
    });

    test('appends new event type to the end when sort_order is omitted', function (): void {
        $maxSortOrder = (int) EventType::query()->max('sort_order');

        asUser($this->globalCoordinator)->post(route('eventTypes.store'), [
            'name' => ['lt' => 'Seminaras', 'en' => 'Seminar'],
            'slug' => 'seminaras',
            'is_active' => true,
        ])->assertRedirect(route('eventTypes.index'));

        $created = EventType::query()->where('slug', 'seminaras')->sole();
        expect($created->sort_order)->toBe($maxSortOrder + 1);
    });

    test('can reorder event types and flushes cached event type lists', function (): void {
        $first = EventType::factory()->create(['slug' => 'pirmas', 'sort_order' => 1]);
        $second = EventType::factory()->create(['slug' => 'antras', 'sort_order' => 2]);

        Cache::put('all-event-types-for-inertia', ['stale']);
        Cache::tags(['calendar'])->put('calendar_filter_options_lt', ['stale'], 3600);

        asUser($this->globalCoordinator)
            ->from(route('eventTypes.index'))
            ->post(route('eventTypes.reorder'), [
                'event_types' => [
                    ['id' => $second->id, 'sort_order' => 0],
                    ['id' => $first->id, 'sort_order' => 1],
                    ['id' => $this->eventType->id, 'sort_order' => 2],
                ],
            ])
            ->assertRedirect(route('eventTypes.index'))
            ->assertSessionHas('success');

        expect($second->fresh()->sort_order)->toBe(0)
            ->and($first->fresh()->sort_order)->toBe(1)
            ->and($this->eventType->fresh()->sort_order)->toBe(2)
            ->and(Cache::has('all-event-types-for-inertia'))->toBeFalse()
            ->and(Cache::tags(['calendar'])->has('calendar_filter_options_lt'))->toBeFalse();
    });

    test('rejects reorder when an event type id does not exist', function (): void {
        asUser($this->globalCoordinator)
            ->post(route('eventTypes.reorder'), [
                'event_types' => [
                    ['id' => $this->eventType->id, 'sort_order' => 0],
                    ['id' => 999999, 'sort_order' => 1],
                ],
            ])
            ->assertStatus(403);
    });
});
