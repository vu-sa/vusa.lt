<?php

use App\Events\RecordUpdated;
use App\Models\Comment;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\AssignedToResourceNotification;
use App\States\ReservationResource\Cancelled;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;

pest()->use(RefreshDatabase::class);
use App\Http\Middleware\HandleInertiaRequests;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();

    $this->user = makeUser($this->tenant);

    $this->resources = Resource::factory()->for($this->tenant)->count(3)->create(['is_reservable' => true]);

    $this->admin = User::factory()->create();

    $resourceManagerDuty = Duty::factory()->for(Institution::factory()->for($this->tenant))
        ->hasAttached($this->admin, ['start_date' => now()->subDay(), 'end_date' => now()->addDays(1)])->create();

    $resourceManagerDuty->assignRole(ResponsibilitySeeder::RESERVATIONS);

    $this->reservation = Reservation::factory()->hasAttached($this->resources)->create();

    $this->reservationManager = User::factory()->hasAttached($this->reservation)->create();
});

describe('index', function (): void {
    test('does not return activeReservations on full visit', function (): void {
        asUserWithInertia($this->admin)->get(route('reservations.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reservations/IndexReservation')
                ->missing('activeReservations')
                ->has('reservations.data')
            );
    });

    test('returns only reservationCart on partial reload', function (): void {
        $response = asUser($this->admin)
            ->withHeaders([
                'X-Inertia' => 'true',
                'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
                'X-Inertia-Partial-Component' => 'Admin/Reservations/IndexReservation',
                'X-Inertia-Partial-Data' => 'reservationCart',
            ])
            ->get(route('reservations.index'));

        $response->assertOk()
            ->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', 'Admin/Reservations/IndexReservation')
            ->assertJsonStructure(['props' => ['reservationCart']])
            ->assertJsonMissingPath('props.reservations')
            ->assertJsonMissingPath('props.activeReservations');
    });

    test('rows match the ReservationPresenter shape', function (): void {
        asUserWithInertia($this->reservationManager)->get(route('reservations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reservations.data.0.id', $this->reservation->id)
                ->whereType('reservations.data.0.name', 'string')
                ->whereType('reservations.data.0.start_time', 'string')
                ->whereType('reservations.data.0.users.0.id', 'string')
                ->whereType('reservations.data.0.users.0.profile_photo_path', 'string|null')
                ->whereType('reservations.data.0.resources.0.tenant.id', 'integer')
                ->whereType('reservations.data.0.resources.0.pivot.id', 'integer')
                ->whereType('reservations.data.0.resources.0.pivot.quantity', 'integer')
                ->whereType('reservations.data.0.resources.0.pivot.state', 'string')
                ->whereType('reservations.data.0.resources.0.pivot.returned_at', 'string|null')
                ->where('reservations.data.0.resources.0.pivot.approvable', false)
                ->where('reservations.data.0.resources.0.pivot.cancellable', true)
            );
    });
});

describe('database collection API', function (): void {
    test('returns the paginated reservation rows for a resource manager', function (): void {
        $response = $this->actingAs($this->admin)->getJson(route('api.v1.admin.reservations.index'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $this->reservation->id)
            ->assertJsonStructure([
                'data' => ['items', 'total', 'per_page', 'current_page', 'last_page'],
            ]);
    });

    test('gives a member without the list permission only their own reservations', function (): void {
        $own = Reservation::factory()->hasAttached($this->resources->first())->create();
        $own->users()->attach($this->user->id);

        $this->actingAs($this->user)
            ->getJson(route('api.v1.admin.reservations.index'))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $own->id);
    });

    test('keeps a member to their own reservations even when asking for the administered scope', function (): void {
        $this->actingAs($this->user)
            ->getJson(route('api.v1.admin.reservations.index', ['scope' => 'administered']))
            ->assertOk()
            ->assertJsonPath('data.total', 0);
    });

    test('shows a resource manager without the list permission the reservations of their units only', function (): void {
        $manager = makeUser($this->tenant);
        $manager->current_duties->first()->givePermissionTo('resources.update.padalinys');
        $foreign = Resource::factory()->for(Tenant::query()->whereKeyNot($this->tenant->id)->first())->create(['is_reservable' => true]);
        Reservation::factory()->hasAttached($foreign)->create();

        $this->actingAs($manager)
            ->getJson(route('api.v1.admin.reservations.index', ['scope' => 'administered']))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $this->reservation->id);
        $this->actingAs($manager)->getJson(route('api.v1.admin.reservations.index'))->assertOk()->assertJsonPath('data.total', 0);
    });

    test("a reservation belongs to the units of its resources and of its reservers' current or upcoming terms", function (string $readerUnit, bool $visible): void {
        [$formerTenant, $currentTenant, $incomingTenant] = Tenant::query()->whereKeyNot($this->tenant->id)->limit(3)->get()->all();
        foreach ([
            [$formerTenant, today()->subYear(), today()->subDay()],
            [$currentTenant, today()->subMonth(), today()],
            [$incomingTenant, today()->addWeek(), null],
        ] as [$tenant, $startDate, $endDate]) {
            $duty = Duty::factory()->for(Institution::factory()->for($tenant))->create();
            $this->reservationManager->duties()->attach($duty, ['start_date' => $startDate, 'end_date' => $endDate]);
        }

        $reader = makeUser(match ($readerUnit) {
            'former' => $formerTenant,
            'current' => $currentTenant,
            'incoming' => $incomingTenant,
            'resource' => $this->tenant,
        });
        $reader->givePermissionTo(['reservations.read.padalinys', 'comments.delete.padalinys']);

        asUser($reader)->get(route('reservations.show', $this->reservation))->assertStatus($visible ? 200 : 403);

        $comment = Comment::factory()->for($this->reservation, 'commentable')->for($this->reservationManager)->create();
        expect(Gate::forUser($reader)->allows('view', $comment))->toBe($visible)
            ->and(Gate::forUser($reader)->allows('delete', $comment))->toBe($visible);
    })->with([
        'former reserver unit' => ['former', false],
        'current reserver unit on its last day' => ['current', true],
        'incoming reserver unit' => ['incoming', true],
        'resource owner' => ['resource', true],
    ]);
});

describe('auth: simple user', function (): void {
    test('opens the reservation list with only their own reservations', function (): void {
        $own = Reservation::factory()->hasAttached($this->resources->first())->create();
        $own->users()->attach($this->user->id);

        asUserWithInertia($this->user)->get(route('reservations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reservations/IndexReservation')
                ->where('onlyOwn', true)
                ->has('reservations.data', 1)
                ->where('reservations.data.0.id', $own->id)
            );
    });

    test('can access reservation create page', function (): void {
        asUser($this->user)->get(route('reservations.create'))->assertStatus(200);
    });

    test('can store reservation', function (): void {
        asUserWithInertia($this->user)->get(route('reservations.create'))->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Reservations/CreateReservation')
            ->has('defaultDateTimeRange')
        );

        $reservation = Reservation::factory()->make([
            'name' => 'test',
            'resources' => $this->resources->map(fn ($resource) => ['id' => $resource->id, 'quantity' => 1])->toArray(),
        ]);

        $response = asUser($this->user)->post(route('reservations.store'),
            $reservation->toArray()
        );

        $response->assertRedirect();

        $this->followRedirects($response)
            ->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Reservations/ShowReservation')
            ->whereNot('reservation', null)
            ->where('reservation.name', $reservation->name)
            );
    });

    test('can\'t access existing reservation', function (): void {

        $response = asUser($this->user)->get(route('reservations.show', $this->reservation->id));

        $response->assertStatus(403);
    });
    test('can access reservation after they are assigned to it', function (): void {
        Notification::fake();

        $response = asUser($this->reservationManager)->from(route('dashboard'))->put(route('reservations.add-users', $this->reservation->id), [
            'users' => [$this->user->id],
        ]);

        Notification::assertSentTo($this->user, AssignedToResourceNotification::class);

        $response->assertRedirect(route('dashboard'));

        $this->followRedirects($response)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ShowAdminHome')
                ->where('flash.success', __('messages.users_attached_to_reservation'))
            );

        $response = asUser($this->user)->get(route('reservations.show', $this->reservation->id));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Reservations/ShowReservation')
            ->whereNot('reservation', null)
            ->where('reservation.id', $this->reservation->id)
        );
    });

    test('can update reservation resource state from created to cancelled after they are assigned to it', function (): void {
        $reservation = Reservation::factory()->has(Resource::factory())->create();

        $resource = $reservation->resources->first();

        $reservation->users()->attach($this->user->id);

        asUser($this->user)->get(route('reservations.show', $reservation->id));

        $response = $this->post(route('approvals.store'), [
            'approvable_type' => 'reservation_resource',
            'approvable_id' => (string) $resource->pivot->id,
            'expected_state' => 'created',
            'decision' => 'cancelled',
        ]);

        // Check if the response has an error flash message
        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();
        $response->assertSessionHas('success');

        $resource = $reservation->load(['resources' => fn ($query) => $query->where('resources.id', $resource->id)])->resources->first();

        // assert that the resource is in canceled state
        expect($resource->pivot->state::class)->toEqual(Cancelled::class);
    });

});

describe('auth: reservation manager', function (): void {
    test('sees their own reservation in the list, and no one else\'s', function (): void {
        Reservation::factory()->hasAttached($this->resources->first())->create();

        asUserWithInertia($this->reservationManager)->get(route('reservations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('reservations.data', 1)
                ->where('reservations.data.0.id', $this->reservation->id)
            );
    });

    test('ignores an invalid optional availability range on the record page', function (): void {
        asUser($this->reservationManager)->get(route('reservations.show', [
            'reservation' => $this->reservation,
            'dateTimeRange' => ['start' => 'invalid'],
            'except-resources' => [['invalid']],
        ]))
            ->assertOk()
            ->assertSessionHasNoErrors()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reservations/ShowReservation')
                ->where('reservation.id', $this->reservation->id)
            );
    });

    test('can access existing reservation', function (): void {
        $response = asUserWithInertia($this->reservationManager)->get(route('reservations.show', $this->reservation->id));

        $metadata = [
            'listeners' => [['channel' => ['name' => "records.reservation.{$this->reservation->id}", 'type' => 'private'], 'events' => ['record.updated']]],
            'throttle' => 500,
        ];
        $response->assertJsonPath('liveProps', array_fill_keys(['reservation', 'decisionTarget', 'can'], $metadata));
        $response->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Reservations/ShowReservation')
            ->whereNot('reservation', null)
            ->where('reservation.id', $this->reservation->id)
            ->missing('allUsers')
            ->reload(fn (Assert $reload) => $reload->missing('allUsers'), only: 'allUsers')
        );
    });

    // The record page's row actions read the same flags as the collection page (ReservationPresenter::tableRows()),
    // so a row can never offer what the server would refuse.
    test('the record carries the flagged decision target and per-record permissions', function (): void {
        $response = asUser($this->reservationManager)->get(route('reservations.show', $this->reservation->id));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('decisionTarget.id', $this->reservation->id)
            ->has('decisionTarget.resources', 3)
            ->has('decisionTarget.resources.0.pivot', fn (Assert $pivot) => $pivot
                ->has('id')
                ->has('state')
                ->where('cancellable', true)
                ->where('approvable', false)
                ->where('backtrackable', false)
                ->etc())
            ->has('can.update')
            ->has('can.delete')
            ->has('can.addUsers')
            ->whereType('reservation.id', 'string')
            ->whereType('reservation.name', 'string')
            ->whereType('reservation.users.0.phone', 'string|null')
            ->whereType('reservation.resources.0.image_url', 'string|null')
            ->whereType('reservation.resources.0.photo_url', 'string|null')
            ->whereType('reservation.resources.0.managers', 'array')
            ->whereType('reservation.resources.0.pivot.approvals', 'array')
            ->has('reservation.resources.0.can_edit'));
    });

    test('can update reservation resource state from created to cancelled', function (): void {
        $resource = $this->reservation->resources->first();

        asUser($this->reservationManager)->get(route('reservations.show', $this->reservation->id))
            ->assertStatus(200);

        $response = $this->post(route('approvals.store'), [
            'approvable_type' => 'reservation_resource',
            'approvable_id' => (string) $resource->pivot->id,
            'expected_state' => 'created',
            'decision' => 'cancelled',
        ]);

        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();
        $response->assertSessionHas('success');

        $resource = $this->reservation->load(['resources' => fn ($query) => $query->where('resources.id', $resource->id)])->resources->first();

        // assert that the resource is in canceled state
        expect($resource->pivot->state::class)->toEqual(Cancelled::class);
    });

    test('a participant withdraws a reservation nobody has approved', function (): void {
        asUser($this->reservationManager)->delete(route('reservations.destroy', $this->reservation));

        expect(Reservation::query()->find($this->reservation->id))->toBeNull();
    });

    test('a participant cannot delete a reservation once one of its resources is approved', function (): void {
        $this->reservation->resources()->attach(
            Resource::factory()->create(['tenant_id' => $this->tenant->id])->id,
            ['quantity' => 1, 'state' => 'reserved'],
        );

        asUser($this->reservationManager)->delete(route('reservations.destroy', $this->reservation))->assertForbidden();

        expect(Reservation::query()->find($this->reservation->id))->not->toBeNull();
    });

    test('adding users refuses ids that are not users', function (): void {
        asUser($this->reservationManager)
            ->put(route('reservations.add-users', $this->reservation->id), ['users' => ['not-a-user']])
            ->assertSessionHasErrors('users.0');

        expect($this->reservation->users()->count())->toBe(1);
    });

    test('reloading resources without a range measures capacity over the reservation itself', function (): void {
        asUserWithInertia($this->reservationManager)->get(route('reservations.show', $this->reservation->id))
            ->assertInertia(fn (Assert $page) => $page
                ->missing('allResources')
                ->reloadOnly('allResources', fn (Assert $reload) => $reload->has('allResources')));
    });

    test('a reversed resource range is ignored rather than breaking the page', function (): void {
        asUser($this->reservationManager)
            ->get(route('reservations.show', [
                'reservation' => $this->reservation->id,
                'dateTimeRange' => ['start' => 2_000, 'end' => 1_000],
            ]))
            ->assertOk()
            ->assertSessionHasNoErrors();
    });
});

test('adding a participant refreshes the reservation once and adding them again is a no-op', function (): void {
    Notification::fake();
    Event::fake([RecordUpdated::class]);
    $participant = makeUser($this->tenant);
    $url = route('reservations.add-users', $this->reservation);

    $client = asUser($this->reservationManager);
    $client->put($url, ['users' => [$participant->id]])->assertSessionHas('success');
    $client->put($url, ['users' => [$participant->id]])->assertSessionHas('success');

    expect($this->reservation->users()->whereKey($participant->id)->count())->toBe(1);
    Event::assertDispatchedOnce(RecordUpdated::class);
    Event::assertDispatched(RecordUpdated::class, fn (RecordUpdated $event) => $event->broadcastOn()->name === "private-records.reservation.{$this->reservation->id}");
});

describe('reservationResources.show', function (): void {
    test('redirects a reservation participant to the reservation', function (): void {
        $pivot = $this->reservation->resources()->first()->pivot;

        asUser($this->reservationManager)
            ->get(route('reservationResources.show', $pivot->id))
            ->assertRedirectToRoute('reservations.show', $this->reservation);
    });

    test('refuses to disclose the reservation redirect to an outsider', function (): void {
        $pivot = $this->reservation->resources()->first()->pivot;

        asUser($this->user)
            ->get(route('reservationResources.show', $pivot->id))
            ->assertForbidden();
    });
});

describe('reservationResources.store', function (): void {
    /**
     * ReservationPolicy::create() lets every user create reservations, so the Form Request's
     * class-level `can('create', Reservation::class)` says yes to everyone. Without a check on
     * the reservation_id coming in from the request, that let any user attach resources to
     * somebody else's reservation.
     */
    test('a user attached to the reservation can add a resource to it', function (): void {
        $resource = Resource::factory()->for($this->tenant)->create(['is_reservable' => true, 'capacity' => 1]);

        asUser($this->reservationManager)
            ->post(route('reservationResources.store'), [
                'reservation_id' => $this->reservation->id,
                'resource_id' => $resource->id,
                'quantity' => 1,
                'start_time' => now()->addDay()->getTimestampMs(),
                'end_time' => now()->addDay()->addHours(2)->getTimestampMs(),
            ])
            ->assertRedirect()->assertSessionHasNoErrors();

        expect($this->reservation->resources()->where('resources.id', $resource->id)->exists())->toBeTrue();
    });

    test('an unrelated user cannot add a resource to someone else\'s reservation', function (): void {
        $resource = Resource::factory()->for($this->tenant)->create();
        $outsider = makeUser($this->tenant);

        asUser($outsider)
            ->post(route('reservationResources.store'), [
                'reservation_id' => $this->reservation->id,
                'resource_id' => $resource->id,
                'quantity' => 1,
                'start_time' => now()->addDay()->getTimestampMs(),
                'end_time' => now()->addDay()->addHours(2)->getTimestampMs(),
            ])
            ->assertStatus(403);

        expect($this->reservation->resources()->where('resources.id', $resource->id)->exists())->toBeFalse();
    });

    test('a nonexistent reservation_id is rejected by validation', function (): void {
        $resource = Resource::factory()->for($this->tenant)->create();

        asUser($this->reservationManager)
            ->post(route('reservationResources.store'), [
                'reservation_id' => '99999999',
                'resource_id' => $resource->id,
                'quantity' => 1,
                'start_time' => now()->addDay()->getTimestampMs(),
                'end_time' => now()->addDay()->addHours(2)->getTimestampMs(),
            ])
            ->assertStatus(302)
            ->assertSessionHasErrors('reservation_id');
    });
});

describe('reservationResources.destroy', function (): void {
    test('a user attached to the reservation can delete a resource item from it', function (): void {
        $pivot = $this->reservation->resources()->first()->pivot;

        asUser($this->reservationManager)
            ->delete(route('reservationResources.destroy', $pivot->id))
            ->assertRedirect();

        expect($this->reservation->fresh()->resources()->where('reservation_resource.id', $pivot->id)->exists())->toBeFalse();
    });

    test('an outsider cannot delete a resource item from someone else\'s reservation', function (): void {
        $pivot = $this->reservation->resources()->first()->pivot;
        $outsider = makeUser($this->tenant);

        asUser($outsider)
            ->delete(route('reservationResources.destroy', $pivot->id))
            ->assertStatus(403);

        expect($this->reservation->fresh()->resources()->where('reservation_resource.id', $pivot->id)->exists())->toBeTrue();
    });
});

describe('reservations.destroy', function (): void {
    test('an owner can delete their reservation, permanently removing it and attached pivots', function (): void {
        $reservation = Reservation::factory()->hasAttached($this->resources)->create();
        $reservation->users()->attach($this->user->id);

        asUser($this->user)
            ->delete(route('reservations.destroy', $reservation->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('reservations', ['id' => $reservation->id]);
        $this->assertDatabaseMissing('reservation_resource', ['reservation_id' => $reservation->id]);
        $this->assertDatabaseMissing('reservation_user', ['reservation_id' => $reservation->id]);
    });

    test('an outsider cannot delete someone else\'s reservation', function (): void {
        $outsider = makeUser($this->tenant);

        asUser($outsider)
            ->delete(route('reservations.destroy', $this->reservation->id))
            ->assertStatus(403);

        $this->assertDatabaseHas('reservations', ['id' => $this->reservation->id]);
    });
});
