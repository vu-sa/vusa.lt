<?php

use App\Enums\ApprovalDecision;
use App\Models\Approval;
use App\Models\Pivots\ReservationResource;
use App\Models\Reservation;
use App\Models\ReservationDraft;
use App\Models\ReservationDraftItem;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\Tenant;
use App\Support\MorphMap;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->otherTenant = Tenant::factory()->create();

    // Manages $this->tenant's resources, but not $this->otherTenant's.
    $this->manager = makeTenantUser(ResponsibilitySeeder::RESERVATIONS, $this->tenant);

    // Holds a duty in the tenant, but no resources.update.padalinys — administers nothing.
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

    $this->myResource = Resource::factory()->for($this->tenant)->create();
    $this->foreignResource = Resource::factory()->for($this->otherTenant)->create();
});

/**
 * Attach a resource to a reservation in a given state.
 */
function attachResource(Reservation $reservation, Resource $resource, string $state, array $overrides = []): void
{
    $reservation->resources()->attach($resource->id, [
        'quantity' => 1,
        'start_time' => $overrides['start_time'] ?? now()->subDay(),
        'end_time' => $overrides['end_time'] ?? now()->addDays(3),
        'state' => $state,
        'returned_at' => $overrides['returned_at'] ?? null,
    ]);
}

describe('overview counts', function (): void {
    test('counts only the items in tenants the user manages', function (): void {
        $mine = Reservation::factory()->create(['name' => 'Uses my resource']);
        attachResource($mine, $this->myResource, 'created');

        $foreign = Reservation::factory()->create(['name' => 'Uses only a foreign resource']);
        attachResource($foreign, $this->foreignResource, 'created');

        asUserWithInertia($this->manager)->get(route('dashboard.reservations'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/ShowReservations')
                ->where('managesResources', true)
                ->where('counts.approve', 1)
                ->where('counts.takeBack', 0)
                ->where('counts.lateReturns', 0)
            );
    });

    test('lent items and overdue items are counted apart', function (): void {
        $lent = Reservation::factory()->create();
        attachResource($lent, $this->myResource, 'lent');

        $late = Reservation::factory()->create();
        attachResource($late, $this->myResource, 'lent', ['end_time' => now()->subDay()]);

        $done = Reservation::factory()->create();
        attachResource($done, $this->myResource, 'returned', ['end_time' => now()->subDay()]);

        asUserWithInertia($this->manager)->get(route('dashboard.reservations'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts.takeBack', 2)
                ->where('counts.lateReturns', 1)
            );
    });

    test('mine counts only the user\'s own reservations that are still in flight', function (): void {
        $own = Reservation::factory()->hasAttached($this->manager)->create();
        attachResource($own, $this->myResource, 'created');

        $closed = Reservation::factory()->hasAttached($this->manager)->create();
        attachResource($closed, $this->myResource, 'returned');

        $someoneElses = Reservation::factory()->create();
        attachResource($someoneElses, $this->myResource, 'created');

        asUserWithInertia($this->manager)->get(route('dashboard.reservations'))
            ->assertInertia(fn (Assert $page) => $page->where('counts.mine', 1));
    });

    test('the lists are deferred and load as one group', function (): void {
        $queued = [
            'approve' => ['created', now()->addDays(3)],
            'handOver' => ['reserved', now()->addDays(3)],
            'takeBack' => ['lent', now()->subDay()],
            'close' => ['created', now()->subDays(2)],
        ];

        foreach ($queued as $queue => [$state, $end]) {
            $queued[$queue] = Reservation::factory()->create();
            attachResource($queued[$queue], $this->myResource, $state, ['start_time' => $end->copy()->subDays(5), 'end_time' => $end]);
        }
        $queued['approve']->users()->attach($this->manager);

        asUserWithInertia($this->manager)->get(route('dashboard.reservations'))
            ->assertInertia(fn (Assert $page) => $page
                ->missing('takeBack')
                ->missing('approve')
                ->missing('handOver')
                ->missing('close')
                ->missing('myUpcoming')
                ->loadDeferredProps('secondary', fn (Assert $deferred) => $deferred
                    ->has('takeBack', 1)->where('takeBack.0.id', $queued['takeBack']->id)
                    ->has('approve', 1)->where('approve.0.id', $queued['approve']->id)
                    ->has('handOver', 1)->where('handOver.0.id', $queued['handOver']->id)
                    ->has('close', 1)->where('close.0.id', $queued['close']->id)
                    ->has('myUpcoming', 1)->where('myUpcoming.0.id', $queued['approve']->id)
                )
            );
    });

    test('a queue row carries the photo of each item, and null without one', function (): void {
        Storage::fake(config('media-library.disk_name'));
        $this->myResource->addMedia(UploadedFile::fake()->image('projector.jpg'))->toMediaCollection('images');
        $plain = Resource::factory()->for($this->myResource->tenant)->create();

        $reservation = Reservation::factory()->create();
        attachResource($reservation, $this->myResource, 'created', ['start_time' => now()->addDay(), 'end_time' => now()->addDays(2)]);
        attachResource($reservation, $plain, 'created', ['start_time' => now()->addDay(), 'end_time' => now()->addDays(2)]);

        asUserWithInertia($this->manager)->get(route('dashboard.reservations'))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $deferred) => $deferred
                    ->where('approve.0.resources', fn ($resources): bool => collect($resources)->firstWhere('id', $plain->id)['image_url'] === null
                        && str_contains((string) collect($resources)->firstWhere('id', $this->myResource->id)['image_url'], 'projector'))
                ));
    });

    test('every unfinished item is in one queue, whose count matches the list it links to', function (): void {
        $windows = ['open' => now()->addDay(), 'late' => now()->subDays(3), 'stale' => now()->subDays(200)];

        foreach ($windows as $end) {
            foreach (['created', 'reserved', 'lent', 'returned'] as $state) {
                attachResource(Reservation::factory()->create(), $this->myResource, $state, ['start_time' => $end->copy()->subDay(), 'end_time' => $end]);
            }
        }
        attachResource(Reservation::factory()->create(), $this->foreignResource, 'created');

        $total = fn (array $filters): int => asUser($this->manager)
            ->getJson(route('api.v1.admin.reservations.index', ['scope' => 'administered', ...$filters]))
            ->assertOk()->json('data.total');

        // Nine unfinished items: the lent ones stay returns however old, the rest close once ended.
        asUserWithInertia($this->manager)->get(route('dashboard.reservations'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts.approve', 1)
                ->where('counts.handOver', 1)
                ->where('counts.takeBack', 3)
                ->where('counts.lateReturns', 2)
                ->where('counts.close', 4)
            );

        expect($total(['state' => ['created'], 'period' => 'open']))->toBe(1)
            ->and($total(['state' => ['reserved'], 'period' => 'open']))->toBe(1)
            ->and($total(['state' => ['lent']]))->toBe(3)
            ->and($total(['state' => ['created', 'reserved'], 'overdue' => 1]))->toBe(4);
    });

    test('a queue row holds only that queue\'s items, so no item is in two queues', function (): void {
        $mixed = Reservation::factory()->create();
        $expired = Resource::factory()->for($this->tenant)->create();
        $lent = Resource::factory()->for($this->tenant)->create();
        attachResource($mixed, $this->myResource, 'created');
        attachResource($mixed, $expired, 'reserved', ['end_time' => now()->subDays(2)]);
        attachResource($mixed, $lent, 'lent', ['end_time' => now()->subDays(20)]);
        attachResource($mixed, $this->foreignResource, 'created');

        asUserWithInertia($this->manager)->get(route('dashboard.reservations'))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $deferred) => $deferred
                    ->has('approve.0.resources', 1)
                    ->where('approve.0.resources.0.id', $this->myResource->id)
                    ->has('close.0.resources', 1)
                    ->where('close.0.resources.0.id', $expired->id)
                    ->has('takeBack.0.resources', 1)
                    ->where('takeBack.0.resources.0.id', $lent->id)
                    ->has('handOver', 0)
                )
            );
    });

    test('returns are ordered by the item\'s own date, with long-lost loans last', function (): void {
        $dates = ['lost' => now()->subDays(100), 'next week' => now()->addWeek(), 'late' => now()->subDays(3)];

        foreach ($dates as $name => $end) {
            attachResource(
                Reservation::factory()->create(['name' => $name, 'end_time' => now()->addMonth()]),
                $this->myResource, 'lent', ['start_time' => $end->copy()->subDay(), 'end_time' => $end],
            );
        }

        // One item lost long ago does not bury the one that was due yesterday.
        $mixed = Reservation::factory()->create(['name' => 'mixed']);
        attachResource($mixed, $this->myResource, 'lent', ['end_time' => now()->subDays(90)]);
        attachResource($mixed, Resource::factory()->for($this->tenant)->create(), 'lent', ['end_time' => now()->subDay()]);

        asUserWithInertia($this->manager)->get(route('dashboard.reservations'))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $deferred) => $deferred
                    ->where('takeBack.0.name', 'mixed')
                    ->where('takeBack.1.name', 'late')
                    ->where('takeBack.2.name', 'next week')
                    ->where('takeBack.3.name', 'lost')
                )
            );
    });

    test('someone who manages nothing gets empty queues', function (): void {
        attachResource(Reservation::factory()->create(), $this->myResource, 'created');

        asUserWithInertia($this->admin)->get(route('dashboard.reservations'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('managesResources', false)
                ->where('counts.approve', 0)
                ->loadDeferredProps('secondary', fn (Assert $deferred) => $deferred->has('approve', 0)->etc())
            );
    });

    test('browseCategories lists only categories with reservable resources', function (): void {
        $category = ResourceCategory::factory()->create(['name' => ['lt' => 'Garso technika', 'en' => 'Audio']]);
        $emptyCategory = ResourceCategory::factory()->create(['name' => ['lt' => 'Tuščia', 'en' => 'Empty']]);

        Resource::factory()->for($this->tenant)->create([
            'resource_category_id' => $category->id,
            'is_reservable' => true,
        ]);
        Resource::factory()->for($this->tenant)->create([
            'resource_category_id' => $emptyCategory->id,
            'is_reservable' => false,
        ]);

        asUserWithInertia($this->admin)->get(route('dashboard.reservations'))
            ->assertInertia(function (Assert $page) use ($category, $emptyCategory): void {
                $categories = collect($page->toArray()['props']['browseCategories']);

                expect($categories->pluck('id'))->toContain($category->id)
                    ->not->toContain($emptyCategory->id);

                $matched = $categories->firstWhere('id', $category->id);
                expect($matched['filter_value'])->toBe('Garso technika')
                    ->and($matched['count'])->toBe(1);
            });
    });
});

describe('table payload flags', function (): void {
    test('approvable is true only for the pivots whose tenant the user manages', function (): void {
        // A single reservation mixing both tenants' resources — the crux of the permission model.
        $mixed = Reservation::factory()->create();
        attachResource($mixed, $this->myResource, 'created');
        attachResource($mixed, $this->foreignResource, 'created');

        asUserWithInertia($this->manager)->get(route('reservations.index'))
            ->assertInertia(function (Assert $page): void {
                $resources = collect($page->toArray()['props']['reservations']['data'][0]['resources'])
                    ->keyBy('id');

                expect($resources[$this->myResource->id]['pivot']['approvable'])->toBeTrue()
                    ->and($resources[$this->foreignResource->id]['pivot']['approvable'])->toBeFalse();
            });
    });

    test('cancellable is false once an item has been lent out', function (): void {
        $lent = Reservation::factory()->hasAttached($this->manager)->create();
        attachResource($lent, $this->myResource, 'lent');

        asUserWithInertia($this->manager)->get(route('reservations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reservations.data.0.resources.0.pivot.cancellable', false)
                ->where('reservations.data.0.resources.0.pivot.state', 'lent')
            );
    });

    test('cancellable is true for the owner while the item is still pending', function (): void {
        $pending = Reservation::factory()->hasAttached($this->manager)->create();
        attachResource($pending, $this->myResource, 'created');

        asUserWithInertia($this->manager)->get(route('reservations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reservations.data.0.resources.0.pivot.cancellable', true)
            );
    });

    test('the record page hands its row actions the same flags, per item', function (): void {
        $mixed = Reservation::factory()->create();
        attachResource($mixed, $this->myResource, 'created');
        attachResource($mixed, $this->foreignResource, 'created');

        asUserWithInertia($this->manager)->get(route('reservations.show', $mixed))
            ->assertOk()
            ->assertInertia(function (Assert $page): void {
                $resources = collect($page->toArray()['props']['decisionTarget']['resources'])->keyBy('id');

                expect($resources[$this->myResource->id]['pivot']['approvable'])->toBeTrue()
                    ->and($resources[$this->foreignResource->id]['pivot']['approvable'])->toBeFalse()
                    ->and($resources[$this->myResource->id]['pivot']['cancellable'])->toBeFalse();
            });
    });

    test('the API serves the same flags as the page', function (): void {
        $pending = Reservation::factory()->create();
        attachResource($pending, $this->myResource, 'created');

        $this->actingAs($this->manager)->getJson(route('api.v1.admin.reservations.index'))
            ->assertOk()
            ->assertJsonPath('data.items.0.resources.0.pivot.approvable', true)
            ->assertJsonPath('data.items.0.resources.0.pivot.backtrackable', false)
            ->assertJsonPath('data.items.0.resources.0.pivot.cancellable', false);
    });

    test('backtrackable requires a managed resource with an active approved decision', function (): void {
        $reservation = Reservation::factory()->create();
        attachResource($reservation, $this->myResource, 'reserved');
        $pivot = ReservationResource::query()->where('reservation_id', $reservation->id)->firstOrFail();

        $approval = Approval::factory()->create([
            'approvable_type' => MorphMap::alias(ReservationResource::class),
            'approvable_id' => (string) $pivot->id,
            'user_id' => $this->manager->id,
            'decision' => ApprovalDecision::Approved,
        ]);

        asUserWithInertia($this->manager)->get(route('reservations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reservations.data.0.resources.0.pivot.backtrackable', true)
            );

        $approval->update(['reverted_at' => now(), 'reverted_by_id' => $this->manager->id]);

        asUserWithInertia($this->manager)->get(route('reservations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reservations.data.0.resources.0.pivot.backtrackable', false)
            );
    });
});

describe('non-manager access', function (): void {
    test('a role without resource managership can open the overview and administers nothing', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('dashboard.reservations'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/ShowReservations')
                ->where('managesResources', false)
                ->where('counts.approve', 0)
            );
    });

    test('a user managing no resources sees none of the administered items', function (): void {
        $plain = makeUser($this->tenant);

        $reservation = Reservation::factory()->create();
        attachResource($reservation, $this->myResource, 'created');

        asUserWithInertia($plain)->get(route('dashboard.reservations'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('managesResources', false)
                ->where('counts.approve', 0)
                ->where('counts.mine', 0)
            );
    });

    test('guests are redirected', function (): void {
        $this->get(route('dashboard.reservations'))->assertRedirect();
    });
});

describe('index filters', function (): void {
    beforeEach(function (): void {
        $this->pending = Reservation::factory()->create(['name' => 'Pending']);
        attachResource($this->pending, $this->myResource, 'created');

        $this->foreignPending = Reservation::factory()->create(['name' => 'Foreign pending']);
        attachResource($this->foreignPending, $this->foreignResource, 'created');

        $this->lentLate = Reservation::factory()->hasAttached($this->manager)->create(['name' => 'Lent late']);
        attachResource($this->lentLate, $this->myResource, 'lent', ['end_time' => now()->subDay()]);
    });

    test('state narrows to reservations holding an item in that state', function (): void {
        $this->actingAs($this->manager)->getJson(route('api.v1.admin.reservations.index', ['state' => ['lent']]))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $this->lentLate->id);
    });

    test('the page URL form state=a,b is accepted', function (): void {
        asUserWithInertia($this->manager)->get(route('reservations.index', ['state' => 'created,lent']))
            ->assertInertia(fn (Assert $page) => $page->has('reservations.data', 3));
    });

    test('scope=administered only counts items in managed tenants', function (): void {
        $this->actingAs($this->manager)->getJson(route('api.v1.admin.reservations.index', ['scope' => 'administered', 'state' => ['created']]))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $this->pending->id);
    });

    test('scope=mine only lists the user\'s own reservations', function (): void {
        $this->actingAs($this->manager)->getJson(route('api.v1.admin.reservations.index', ['scope' => 'mine']))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $this->lentLate->id);
    });

    test('overdue keeps in-flight items whose window has passed', function (): void {
        $this->actingAs($this->manager)->getJson(route('api.v1.admin.reservations.index', ['overdue' => 1]))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $this->lentLate->id);
    });

    test('an unknown state or scope is rejected', function (): void {
        $this->actingAs($this->manager)->getJson(route('api.v1.admin.reservations.index', ['state' => ['nonsense']]))
            ->assertUnprocessable();
        $this->actingAs($this->manager)->getJson(route('api.v1.admin.reservations.index', ['scope' => 'everyone']))
            ->assertUnprocessable();
    });
});

describe('unfinished reservation', function (): void {
    test('the overview shows the user\'s reservation cart, and nothing without one', function (): void {
        asUserWithInertia($this->admin)->get(route('dashboard.reservations'))
            ->assertInertia(fn (Assert $page) => $page->where('reservationCart', null));

        $draft = ReservationDraft::factory()->for($this->admin)->create(['name' => 'Renginys']);
        ReservationDraftItem::factory()->for($draft, 'draft')->for($this->myResource)->create();

        asUserWithInertia($this->admin)->get(route('dashboard.reservations'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reservationCart.name', 'Renginys')
                ->where('reservationCart.count', 1)
            );
    });
});
