<?php

use App\Actions\Trash\ForceDeleteRecord;
use App\Enums\ApprovalDecision;
use App\Events\RecordUpdated;
use App\Models\Approval;
use App\Models\Pivots\ReservationResource;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ApprovalService;
use App\Support\MorphMap;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);

    $this->resourceManager = makeUser($this->tenant);
    $this->resourceManager->duties()->first()->assignRole(ResponsibilitySeeder::RESERVATIONS);

    $this->category = ResourceCategory::factory()->create();
    $this->resource = Resource::factory()->create([
        'tenant_id' => $this->tenant->id,
        'resource_category_id' => $this->category->id,
        'capacity' => 1,
        'is_reservable' => true,
    ]);

    $this->reservation = Reservation::factory()->create([
        'start_time' => now()->addDays(1),
        'end_time' => now()->addDays(1)->addHours(2),
    ]);
    $this->reservation->users()->attach($this->user->id);
    $this->reservation->resources()->attach($this->resource->id, [
        'quantity' => 1,
        'start_time' => $this->reservation->start_time,
        'end_time' => $this->reservation->end_time,
        'state' => 'created',
    ]);

    $this->reservationResource = ReservationResource::query()
        ->where('reservation_id', $this->reservation->id)
        ->where('resource_id', $this->resource->id)
        ->first();
});

describe('ApprovalController@store', function (): void {
    test('resource manager can approve a reservation resource', function (): void {
        asUser($this->resourceManager)
            ->post(route('approvals.store'), [
                'approvable_type' => 'reservation_resource',
                'approvable_id' => (string) $this->reservationResource->id,
                'expected_state' => 'created',
                'decision' => 'approved',
                'step' => 1,
                'notes' => 'Approved for team event',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('approvals', [
            'approvable_id' => (string) $this->reservationResource->id,
            'decision' => ApprovalDecision::Approved->value,
            'user_id' => $this->resourceManager->id,
        ]);
    });

    test('resource manager can approve a reservation resource with a reduced quantity', function (): void {
        $this->reservationResource->update(['quantity' => 3]);

        asUser($this->resourceManager)
            ->post(route('approvals.store'), [
                'approvable_type' => 'reservation_resource',
                'approvable_id' => (string) $this->reservationResource->id,
                'expected_state' => 'created',
                'decision' => 'approved',
                'quantity' => 2,
                'step' => 1,
            ])
            ->assertRedirect();

        expect($this->reservationResource->fresh()->quantity)->toBe(2);

        $this->assertDatabaseHas('approvals', [
            'approvable_id' => (string) $this->reservationResource->id,
            'decision' => ApprovalDecision::Approved->value,
            'user_id' => $this->resourceManager->id,
        ]);
    });

    test('partial approval rejects invalid quantities', function (): void {
        $this->reservationResource->update(['quantity' => 3]);

        asUser($this->resourceManager)
            ->post(route('approvals.store'), [
                'approvable_type' => 'reservation_resource',
                'approvable_id' => (string) $this->reservationResource->id,
                'expected_state' => 'created',
                'decision' => 'approved',
                'quantity' => 0,
                'step' => 1,
            ])
            ->assertSessionHasErrors('quantity');

        expect($this->reservationResource->fresh()->quantity)->toBe(3);

        asUser($this->resourceManager)
            ->post(route('approvals.store'), [
                'approvable_type' => 'reservation_resource',
                'approvable_id' => (string) $this->reservationResource->id,
                'expected_state' => 'created',
                'decision' => 'approved',
                'quantity' => 5,
                'step' => 1,
            ])
            ->assertSessionHas('error');

        expect($this->reservationResource->fresh()->quantity)->toBe(3);
    });

    test('resource manager can reject a reservation resource', function (): void {
        asUser($this->resourceManager)
            ->post(route('approvals.store'), [
                'approvable_type' => 'reservation_resource',
                'approvable_id' => (string) $this->reservationResource->id,
                'expected_state' => 'created',
                'decision' => 'rejected',
                'step' => 1,
                'notes' => 'Resource unavailable',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('approvals', [
            'approvable_id' => (string) $this->reservationResource->id,
            'decision' => ApprovalDecision::Rejected->value,
        ]);
    });

    test('regular user cannot approve a reservation resource', function (): void {
        asUser($this->user)
            ->post(route('approvals.store'), [
                'approvable_type' => 'reservation_resource',
                'approvable_id' => (string) $this->reservationResource->id,
                'expected_state' => 'created',
                'decision' => 'approved',
                'step' => 1,
            ])
            ->assertSessionHas('error');
    });

    test('validation fails for invalid approvable type', function (): void {
        asUser($this->resourceManager)
            ->post(route('approvals.store'), [
                'approvable_type' => 'invalid_type',
                'approvable_id' => (string) $this->reservationResource->id,
                'expected_state' => 'created',
                'decision' => 'approved',
                'step' => 1,
            ])
            ->assertSessionHasErrors('approvable_type');
    });

    test('validation fails for invalid decision', function (): void {
        asUser($this->resourceManager)
            ->post(route('approvals.store'), [
                'approvable_type' => 'reservation_resource',
                'approvable_id' => (string) $this->reservationResource->id,
                'expected_state' => 'created',
                'decision' => 'maybe',
                'step' => 1,
            ])
            ->assertSessionHasErrors('decision');
    });

    test('rejects an unknown expected state', function (): void {
        asUser($this->resourceManager)->post(route('approvals.store'), [
            'approvable_type' => 'reservation_resource',
            'approvable_id' => (string) $this->reservationResource->id,
            'expected_state' => 'unknown',
            'decision' => 'approved',
        ])->assertSessionHasErrors('expected_state');

        expect($this->reservationResource->approvals()->count())->toBe(0);
    });
});

describe('ApprovalController@bulkStore', function (): void {
    test('rejects duplicate items in a bulk decision', function (): void {
        $id = (string) $this->reservationResource->id;

        asUser($this->resourceManager)->post(route('approvals.bulkStore'), [
            'approvable_type' => 'reservation_resource',
            'approvable_ids' => [$id, $id],
            'expected_states' => [$id => 'created'],
            'decision' => 'approved',
        ])->assertSessionHasErrors(['approvable_ids.0', 'approvable_ids.1']);

        expect($this->reservationResource->approvals()->count())->toBe(0);
    });

    test('resource manager can bulk approve multiple reservation resources', function (): void {
        // Create a second reservation resource
        $reservation2 = Reservation::factory()->create([
            'start_time' => now()->addDays(2),
            'end_time' => now()->addDays(2)->addHours(2),
        ]);
        $reservation2->users()->attach($this->user->id);
        $reservation2->resources()->attach($this->resource->id, [
            'quantity' => 1,
            'start_time' => $reservation2->start_time,
            'end_time' => $reservation2->end_time,
            'state' => 'created',
        ]);

        $reservationResource2 = ReservationResource::query()
            ->where('reservation_id', $reservation2->id)
            ->where('resource_id', $this->resource->id)
            ->first();

        asUser($this->resourceManager)
            ->post(route('approvals.bulkStore'), [
                'approvable_type' => 'reservation_resource',
                'approvable_ids' => [
                    (string) $this->reservationResource->id,
                    (string) $reservationResource2->id,
                ],
                'expected_states' => [
                    $this->reservationResource->id => 'created',
                    $reservationResource2->id => 'created',
                ],
                'decision' => 'approved',
                'step' => 1,
            ])
            ->assertRedirect();

        expect(Approval::where('decision', ApprovalDecision::Approved)->count())->toBe(2);
    });

    test('bulk approve skips resources user cannot approve', function (): void {
        // Create a resource in a different tenant
        $otherTenant = Tenant::factory()->create();
        $otherResource = Resource::factory()->create([
            'tenant_id' => $otherTenant->id,
            'resource_category_id' => $this->category->id,
            'capacity' => 1,
            'is_reservable' => true,
        ]);

        // Same reservation as a managed item, so the manager may view it and only the approval check skips it.
        $this->reservation->resources()->attach($otherResource->id, [
            'quantity' => 1,
            'start_time' => $this->reservation->start_time,
            'end_time' => $this->reservation->end_time,
            'state' => 'created',
        ]);

        $otherReservationResource = ReservationResource::query()
            ->where('reservation_id', $this->reservation->id)
            ->where('resource_id', $otherResource->id)
            ->first();

        asUser($this->resourceManager)
            ->post(route('approvals.bulkStore'), [
                'approvable_type' => 'reservation_resource',
                'approvable_ids' => [
                    (string) $this->reservationResource->id,
                    (string) $otherReservationResource->id,
                ],
                'expected_states' => [
                    $this->reservationResource->id => 'created',
                    $otherReservationResource->id => 'created',
                ],
                'decision' => 'approved',
                'step' => 1,
            ])
            ->assertRedirect();

        // Only the first one should be approved (from same tenant)
        expect(Approval::where('decision', ApprovalDecision::Approved)->count())->toBe(1);
    });
});

test('resending a handover advances the item once', function (bool $bulk): void {
    $item = $this->reservationResource;
    $item->update(['state' => 'reserved']);
    $id = (string) $item->id;
    $payload = ['approvable_type' => 'reservation_resource', 'decision' => 'approved', 'step' => 1];
    $payload += $bulk
        ? ['approvable_ids' => [$id], 'expected_states' => [$id => 'reserved']]
        : ['approvable_id' => $id, 'expected_state' => 'reserved'];

    $client = asUser($this->resourceManager);
    $url = route($bulk ? 'approvals.bulkStore' : 'approvals.store');
    $client->post($url, $payload)->assertSessionHas('success');
    $client->post($url, $payload)->assertSessionHas('error', __('reservations.messages.item_already_changed'));

    expect($item->refresh()->state->getValue())->toBe('lent')
        ->and($item->returned_at)->toBeNull()
        ->and($item->approvals()->count())->toBe(1);
})->with(['single' => false, 'bulk' => true]);

test('a stale decision on a closed item says it already changed', function (string $state, bool $bulk): void {
    $item = $this->reservationResource;
    $item->update(['state' => $state]);
    $id = (string) $item->id;
    $payload = ['approvable_type' => 'reservation_resource', 'decision' => 'approved', 'step' => 1];
    $payload += $bulk
        ? ['approvable_ids' => [$id], 'expected_states' => [$id => 'reserved']]
        : ['approvable_id' => $id, 'expected_state' => 'reserved'];

    asUser($this->resourceManager)->post(route($bulk ? 'approvals.bulkStore' : 'approvals.store'), $payload)
        ->assertSessionHas('error', __('reservations.messages.item_already_changed'));

    expect($item->refresh()->state->getValue())->toBe($state)
        ->and($item->approvals()->count())->toBe(0);
})->with(['returned', 'cancelled', 'rejected'])->with(['single' => false, 'bulk' => true]);

test('decision endpoints require the state of every selected item', function (string $action, bool $incomplete): void {
    $id = (string) $this->reservationResource->id;
    $payload = ['approvable_type' => 'reservation_resource', 'decision' => 'approved'];
    $payload += $action === 'store' ? ['approvable_id' => $id] : ['approvable_ids' => [$id]];
    if ($incomplete) {
        $payload['expected_states'] = [$this->reservationResource->id + 1 => 'created'];
    }

    asUser($this->resourceManager)->post(route('approvals.'.$action), $payload)
        ->assertSessionHasErrors($action === 'store' ? 'expected_state' : 'expected_states');

    expect($this->reservationResource->refresh()->state->getValue())->toBe('created');
})->with([
    'single without a state' => ['store', false],
    'bulk without states' => ['bulkStore', false],
    'bulk missing an item state' => ['bulkStore', true],
    'backtrack without states' => ['backtrack', false],
    'backtrack missing an item state' => ['backtrack', true],
]);

test('a bulk request skips an outdated item and processes the other item', function (string $action, string $nextState): void {
    $stale = $this->reservationResource;
    $resource = Resource::factory()->for($this->tenant)->create(['capacity' => 1, 'is_reservable' => true]);
    $this->reservation->resources()->attach($resource->id, [
        'quantity' => 1,
        'start_time' => $this->reservation->start_time,
        'end_time' => $this->reservation->end_time,
        'state' => 'created',
    ]);
    $current = $this->reservation->bookingItems()->where('resource_id', $resource->id)->sole();

    $service = app(ApprovalService::class);
    $service->approve($stale, $this->resourceManager, ApprovalDecision::Approved);
    $service->approve($stale, $this->resourceManager, ApprovalDecision::Approved);
    $service->approve($current, $this->resourceManager, ApprovalDecision::Approved);

    asUser($this->resourceManager)->post(route('approvals.'.$action), [
        'approvable_type' => 'reservation_resource',
        'approvable_ids' => [(string) $stale->id, (string) $current->id],
        'expected_states' => [$stale->id => 'reserved', $current->id => 'reserved'],
        'decision' => 'approved',
    ])->assertSessionHas('success')
        ->assertSessionHas('toast_description', __('reservations.messages.item_already_changed'));

    expect($stale->refresh()->state->getValue())->toBe('lent')
        ->and($current->refresh()->state->getValue())->toBe($nextState);
})->with(['bulk decision' => ['bulkStore', 'lent'], 'backtrack' => ['backtrack', 'created']]);

describe('ApprovalController@history', function (): void {
    beforeEach(function (): void {
        Approval::factory()->create([
            'approvable_type' => MorphMap::alias(ReservationResource::class),
            'approvable_id' => (string) $this->reservationResource->id,
            'user_id' => $this->resourceManager->id,
            'decision' => ApprovalDecision::Approved,
            'notes' => 'Internal reviewer note',
        ]);
    });

    test('resource manager can read the approval history', function (): void {
        asUser($this->resourceManager)
            ->getJson(route('api.v1.admin.approvals.history', [
                'approvable_type' => 'reservation_resource',
                'approvable_id' => (string) $this->reservationResource->id,
            ]))
            ->assertOk()
            ->assertJsonPath('data.0.notes', 'Internal reviewer note');
    });

    test('reservation owner can read the approval history', function (): void {
        asUser($this->user)
            ->getJson(route('api.v1.admin.approvals.history', [
                'approvable_type' => 'reservation_resource',
                'approvable_id' => (string) $this->reservationResource->id,
            ]))
            ->assertOk();
    });

    test('unrelated user cannot read the approval history', function (): void {
        $outsider = makeUser($this->tenant);

        asUser($outsider)
            ->getJson(route('api.v1.admin.approvals.history', [
                'approvable_type' => 'reservation_resource',
                'approvable_id' => (string) $this->reservationResource->id,
            ]))
            ->assertStatus(403);
    });
});

describe('ApprovalController@backtrack', function (): void {
    test('resending a backtrack only reverts one decision', function (): void {
        $item = $this->reservationResource;
        $service = app(ApprovalService::class);
        $first = $service->approve($item, $this->resourceManager, ApprovalDecision::Approved);
        $this->travel(1)->seconds();
        $second = $service->approve($item, $this->resourceManager, ApprovalDecision::Approved);
        $payload = [
            'approvable_type' => 'reservation_resource',
            'approvable_ids' => [(string) $item->id],
            'expected_states' => [$item->id => 'lent'],
        ];

        $client = asUser($this->resourceManager);
        $client->post(route('approvals.backtrack'), $payload)->assertSessionHas('success');
        $client->post(route('approvals.backtrack'), $payload)
            ->assertSessionHas('error', __('reservations.messages.item_already_changed'));

        expect($item->refresh()->state->getValue())->toBe('reserved')
            ->and($second->fresh()->reverted_at)->not->toBeNull()
            ->and($first->fresh()->reverted_at)->toBeNull();
    });

    test('a decision can be undone after its author is permanently deleted', function (): void {
        $item = $this->reservationResource;
        $approver = makeTenantUserWithRole(ResponsibilitySeeder::RESERVATIONS, $this->tenant);
        $approval = app(ApprovalService::class)->approve($item, $approver, ApprovalDecision::Approved);
        $approver->delete();
        expect(ForceDeleteRecord::execute($approver))->toBeNull();

        asUser($this->resourceManager)->post(route('approvals.backtrack'), [
            'approvable_type' => 'reservation_resource',
            'approvable_ids' => [(string) $item->id],
            'expected_states' => [$item->id => 'reserved'],
        ])->assertSessionHas('success');

        expect($item->refresh()->state->getValue())->toBe('created')
            ->and($approval->fresh()->reverted_by_id)->toBe($this->resourceManager->id);
    });

    test('resource manager can undo each approved lifecycle step and keeps the audit trail', function (): void {
        Event::fake([RecordUpdated::class]);

        for ($step = 0; $step < 3; $step++) {
            asUser($this->resourceManager)
                ->post(route('approvals.store'), [
                    'approvable_type' => 'reservation_resource',
                    'approvable_id' => (string) $this->reservationResource->id,
                    'expected_state' => $this->reservationResource->refresh()->state->getValue(),
                    'decision' => 'approved',
                    'step' => 1,
                ])
                ->assertRedirect();
        }

        $this->reservationResource->refresh();
        expect($this->reservationResource->state->getValue())->toBe('returned')
            ->and($this->reservationResource->returned_at)->not->toBeNull();

        foreach (['lent', 'reserved', 'created'] as $index => $expectedState) {
            asUser($this->resourceManager)
                ->post(route('approvals.backtrack'), [
                    'approvable_type' => 'reservation_resource',
                    'approvable_ids' => [(string) $this->reservationResource->id],
                    'expected_states' => [$this->reservationResource->id => $this->reservationResource->state->getValue()],
                    'notes' => $index === 0 ? 'Returned by mistake' : null,
                ])
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->reservationResource->refresh();
            expect($this->reservationResource->state->getValue())->toBe($expectedState);
        }

        expect($this->reservationResource->returned_at)->toBeNull()
            ->and($this->reservationResource->approvals()->whereNotNull('reverted_at')->count())->toBe(3)
            ->and($this->reservationResource->approvals()->where('reversion_notes', 'Returned by mistake')->exists())->toBeTrue();
        Event::assertDispatchedTimes(RecordUpdated::class, 6);
        expect(Event::dispatched(RecordUpdated::class)->map(fn (array $arguments) => $arguments[0]->broadcastOn()->name)->unique()->values()->all())
            ->toBe(["private-records.reservation.{$this->reservation->id}"]);
    });

    test('restoring an early return reports lost capacity and still backtracks other items', function (bool $bulk): void {
        $service = app(ApprovalService::class);
        $returnApproval = $service->fastForward($this->reservationResource, $this->resourceManager)->last();
        $returnedAt = $this->reservationResource->returned_at;

        $replacement = Reservation::factory()->create();
        $replacement->resources()->attach($this->resource->id, [
            'quantity' => 1, 'state' => 'created',
            'start_time' => $this->reservation->start_time, 'end_time' => $this->reservation->end_time,
        ]);

        $ids = [(string) $this->reservationResource->id];
        if ($bulk) {
            $other = Resource::factory()->for($this->tenant)->create(['capacity' => 1, 'is_reservable' => true]);
            $otherItem = $this->reservation->bookingItems()->create([
                'resource_id' => $other->id, 'quantity' => 1,
                'start_time' => $this->reservation->start_time, 'end_time' => $this->reservation->end_time,
            ]);
            $service->fastForward($otherItem->refresh(), $this->resourceManager);
            $ids[] = (string) $otherItem->id;
        }

        $response = asUser($this->resourceManager)->post(route('approvals.backtrack'), [
            'approvable_type' => 'reservation_resource',
            'approvable_ids' => $ids,
            'expected_states' => array_fill_keys($ids, 'returned'),
        ])->assertRedirect();

        $error = __('reservations.messages.backtrack_capacity', ['resource' => $this->resource->name]);
        if ($bulk) {
            $response->assertSessionHas('success')->assertSessionHas('toast_description', $error);
            expect($otherItem->fresh()->state->getValue())->toBe('lent');
        } else {
            $response->assertSessionHas('error', $error);
        }

        expect($this->reservationResource->refresh()->state->getValue())->toBe('returned')
            ->and($this->reservationResource->returned_at)->toEqual($returnedAt)
            ->and($returnApproval->fresh()->reverted_at)->toBeNull();
    })->with(['single selection' => false, 'bulk' => true]);

    test('user without resource management cannot undo an approval', function (bool $inertia): void {
        asUser($this->resourceManager)->post(route('approvals.store'), [
            'approvable_type' => 'reservation_resource',
            'approvable_id' => (string) $this->reservationResource->id,
            'expected_state' => 'created',
            'decision' => 'approved',
            'step' => 1,
        ]);

        $referrer = route('reservations.show', $this->reservation);
        $client = $inertia ? asUserWithInertia($this->user) : asUser($this->user);

        $response = $client->from($referrer)
            ->post(route('approvals.backtrack'), [
                'approvable_type' => 'reservation_resource',
                'approvable_ids' => [(string) $this->reservationResource->id],
                'expected_states' => [$this->reservationResource->id => 'reserved'],
            ]);

        if ($inertia) {
            $response->assertRedirect($referrer)
                ->assertStatus(302)
                ->assertSessionHas('error', __('reservations.messages.backtrack_forbidden'));
        } else {
            $response->assertForbidden();
        }

        expect($this->reservationResource->refresh()->state->getValue())->toBe('reserved')
            ->and($this->reservationResource->approvals()->whereNotNull('reverted_at')->exists())->toBeFalse();
    })->with(['direct' => false, 'Inertia' => true]);

    test('a forbidden last item prevents backtracking the whole selection', function (bool $inertia): void {
        $service = app(ApprovalService::class);
        $approval = $service->approve($this->reservationResource, $this->resourceManager, ApprovalDecision::Approved);
        $foreignResource = Resource::factory()->for(Tenant::factory()->create())->create();
        $this->reservation->resources()->attach($foreignResource->id, [
            'quantity' => 1,
            'start_time' => $this->reservation->start_time,
            'end_time' => $this->reservation->end_time,
            'state' => 'reserved',
        ]);
        $foreignPivot = ReservationResource::query()->where('reservation_id', $this->reservation->id)
            ->where('resource_id', $foreignResource->id)->firstOrFail();
        $foreignApproval = Approval::factory()->approved()->create([
            'approvable_type' => MorphMap::alias(ReservationResource::class),
            'approvable_id' => (string) $foreignPivot->id,
            'user_id' => $this->resourceManager->id,
        ]);
        $referrer = route('reservations.show', $this->reservation);
        $client = $inertia ? asUserWithInertia($this->resourceManager) : asUser($this->resourceManager);

        $response = $client->from($referrer)->post(route('approvals.backtrack'), [
            'approvable_type' => 'reservation_resource',
            'approvable_ids' => [(string) $this->reservationResource->id, (string) $foreignPivot->id],
            'expected_states' => [$this->reservationResource->id => 'reserved', $foreignPivot->id => 'reserved'],
        ]);

        if ($inertia) {
            $response->assertRedirect($referrer)
                ->assertSessionHas('error', __('reservations.messages.backtrack_forbidden'));
        } else {
            $response->assertForbidden();
        }
        foreach ([$this->reservationResource, $foreignPivot] as $pivot) {
            expect($pivot->refresh()->state->getValue())->toBe('reserved');
        }
        foreach ([$approval, $foreignApproval] as $record) {
            expect($record->refresh()->reverted_at)->toBeNull()
                ->and($record->reverted_by_id)->toBeNull()
                ->and($record->reversion_notes)->toBeNull();
        }
    })->with(['direct' => false, 'Inertia' => true]);

    test('history identifies who undid an approval', function (): void {
        $approval = Approval::factory()->create([
            'approvable_type' => MorphMap::alias(ReservationResource::class),
            'approvable_id' => (string) $this->reservationResource->id,
            'user_id' => $this->resourceManager->id,
            'decision' => ApprovalDecision::Approved,
            'reverted_at' => now(),
            'reverted_by_id' => $this->resourceManager->id,
            'reversion_notes' => 'Wrong resource',
        ]);

        asUser($this->resourceManager)
            ->getJson(route('api.v1.admin.approvals.history', [
                'approvable_type' => 'reservation_resource',
                'approvable_id' => (string) $this->reservationResource->id,
            ]))
            ->assertOk()
            ->assertJsonPath('data.0.id', $approval->id)
            ->assertJsonPath('data.0.reverted_by.id', $this->resourceManager->id)
            ->assertJsonPath('data.0.reversion_notes', 'Wrong resource');
    });
});

test('approval history shows both names even when the accounts are in the trash or gone', function (bool $purge): void {
    $author = User::factory()->create(['profile_photo_path' => null]);
    $reverter = User::factory()->create(['profile_photo_path' => null]);
    $approval = $this->reservationResource->approvals()->create([
        'decision' => ApprovalDecision::Approved,
        'user_id' => $author->id,
        'reverted_at' => now()->subDay(),
        'reverted_by_id' => $reverter->id,
        'updated_at' => now()->subDay(),
    ]);

    $author->delete();
    $reverter->delete();
    if ($purge) {
        expect(ForceDeleteRecord::execute($author))->toBeNull()
            ->and(ForceDeleteRecord::execute($reverter))->toBeNull();
    }

    $authorActor = ['id' => $purge ? null : $author->id, 'name' => $author->name, 'profile_photo_path' => null];
    $reverterActor = ['id' => $purge ? null : $reverter->id, 'name' => $reverter->name, 'profile_photo_path' => null];
    $client = asUser($this->user);
    $client->getJson(route('api.v1.admin.approvals.history', [
        'approvable_type' => 'reservation_resource',
        'approvable_id' => (string) $this->reservationResource->id,
    ]))->assertOk()
        ->assertJsonPath('data.0.id', $approval->id)
        ->assertJsonPath('data.0.user', $authorActor)
        ->assertJsonPath('data.0.reverted_by', $reverterActor);

    $client->get(route('reservations.show', $this->reservation))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('reservation.resources.0.pivot.approvals.0.id', $approval->id)
            ->where('reservation.resources.0.pivot.approvals.0.user', $authorActor)
            ->where('reservation.resources.0.pivot.approvals.0.reverted_by', $reverterActor));

    $savedApproval = $approval->fresh();
    expect($savedApproval->user_id)->toBe($authorActor['id'])
        ->and($savedApproval->reverted_by_id)->toBe($reverterActor['id'])
        ->and($savedApproval->user_name)->toBe($purge ? $author->name : null)
        ->and($savedApproval->reverted_by_name)->toBe($purge ? $reverter->name : null)
        ->and($savedApproval->updated_at)->toEqual($approval->updated_at);
})->with(['soft deleted' => false, 'permanently deleted' => true]);

describe('a person on the reservation', function (): void {
    beforeEach(function (): void {
        $this->decide = fn (User $user, string $from, string $decision = 'approved', array $extra = []) => asUser($user)
            ->post(route('approvals.store'), [
                'approvable_type' => 'reservation_resource',
                'approvable_id' => (string) $this->reservationResource->id,
                'expected_state' => $from,
                'decision' => $decision,
                'step' => 1,
                ...$extra,
            ]);
    });

    test('marks an approved item as lent, and nothing else', function (string $from, string $to): void {
        $this->reservationResource->update(['state' => $from]);

        ($this->decide)($this->user, $from);

        expect($this->reservationResource->fresh()->state->getValue())->toBe($to)
            ->and($this->reservationResource->approvals()->where('user_id', $this->user->id)->count())->toBe($from === $to ? 0 : 1);
    })->with([
        'pending stays pending' => ['created', 'created'],
        'approved becomes lent' => ['reserved', 'lent'],
        'lent is not returned' => ['lent', 'lent'],
    ]);

    test('cannot change the quantity while marking it as lent', function (): void {
        $this->reservationResource->update(['state' => 'reserved', 'quantity' => 3]);

        ($this->decide)($this->user, 'reserved', extra: ['quantity' => 1])->assertSessionHas('error');

        expect($this->reservationResource->fresh())->quantity->toBe(3)
            ->and($this->reservationResource->fresh()->state->getValue())->toBe('reserved');
    });

    test('cannot close out an approved item, not even by one step', function (): void {
        $this->reservationResource->update(['state' => 'reserved']);

        asUser($this->user)->post(route('approvals.resolve'), [
            'approvable_type' => 'reservation_resource',
            'approvable_ids' => [(string) $this->reservationResource->id],
        ])->assertSessionHas('error');

        expect($this->reservationResource->fresh()->state->getValue())->toBe('reserved')
            ->and($this->reservationResource->approvals()->count())->toBe(0);
    });

    test('cannot act on a reservation they are not on', function (): void {
        $this->reservationResource->update(['state' => 'reserved']);

        ($this->decide)(makeUser($this->tenant), 'reserved');

        expect($this->reservationResource->fresh()->state->getValue())->toBe('reserved');
    });

    test('is offered the action only for approved items they do not manage', function (string $state, bool $lendable): void {
        $this->reservationResource->update(['state' => $state]);
        $this->reservation->users()->attach($this->resourceManager->id);
        $offered = fn (User $user) => data_get(
            asUser($user)->get(route('reservations.show', $this->reservation))->viewData('page')['props'],
            'decisionTarget.resources.0.pivot.lendable',
        );

        expect($offered($this->user))->toBe($lendable)
            ->and($offered($this->resourceManager))->toBeFalse();
    })->with([['created', false], ['reserved', true], ['lent', false]]);
});

describe('ApprovalController@resolve', function (): void {
    beforeEach(function (): void {
        $this->foreignResource = Resource::factory()->for(Tenant::factory()->create())->create();
    });

    /** A fresh reservation whose only item is in the given state. */
    $pivotIn = function (Resource $resource, string $state): ReservationResource {
        $reservation = Reservation::factory()->create();
        $reservation->resources()->attach($resource->id, [
            'quantity' => 1,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(3),
            'state' => $state,
        ]);

        return $reservation->resources->first()->pivot;
    };

    test('drives a pending resource straight to returned in one request', function () use ($pivotIn): void {
        $pivot = $pivotIn($this->resource, 'created');

        asUser($this->resourceManager)->post(route('approvals.resolve'), [
            'approvable_type' => 'reservation_resource',
            'approvable_ids' => [(string) $pivot->id],
            'notes' => 'Never collected, closing out.',
        ])->assertRedirect();

        $pivot->refresh();

        expect($pivot->state->getValue())->toBe('returned')
            ->and($pivot->returned_at)->not->toBeNull();
        // Fast-forwarding must not skip the audit trail: created→reserved→lent→returned.
        expect($pivot->approvals()->count())->toBe(3);
        expect($pivot->approvals()->first()->notes)->toBe('Never collected, closing out.');
    });

    test('resolves a lent resource with the single remaining step', function () use ($pivotIn): void {
        $pivot = $pivotIn($this->resource, 'lent');

        asUser($this->resourceManager)->post(route('approvals.resolve'), [
            'approvable_type' => 'reservation_resource',
            'approvable_ids' => [(string) $pivot->id],
        ])->assertRedirect();

        $pivot->refresh();

        expect($pivot->state->getValue())->toBe('returned')
            ->and($pivot->approvals()->count())->toBe(1);
    });

    test('refuses to resolve a resource belonging to a tenant the user does not manage', function () use ($pivotIn): void {
        $pivot = $pivotIn($this->foreignResource, 'created');

        asUser($this->resourceManager)->post(route('approvals.resolve'), [
            'approvable_type' => 'reservation_resource',
            'approvable_ids' => [(string) $pivot->id],
        ])->assertForbidden();

        $pivot->refresh();

        expect($pivot->state->getValue())->toBe('created')
            ->and($pivot->approvals()->count())->toBe(0);
    });

    test('leaves an already terminal resource untouched', function () use ($pivotIn): void {
        $pivot = $pivotIn($this->resource, 'returned');

        asUser($this->resourceManager)->post(route('approvals.resolve'), [
            'approvable_type' => 'reservation_resource',
            'approvable_ids' => [(string) $pivot->id],
        ])->assertRedirect();

        $pivot->refresh();

        expect($pivot->state->getValue())->toBe('returned')
            ->and($pivot->approvals()->count())->toBe(0);
    });

    test('leaves all resources untouched when any resource in the batch is forbidden', function () use ($pivotIn): void {
        $allowed = $pivotIn($this->resource, 'created');
        $forbidden = $pivotIn($this->foreignResource, 'created');

        asUser($this->resourceManager)->post(route('approvals.resolve'), [
            'approvable_type' => 'reservation_resource',
            'approvable_ids' => [(string) $allowed->id, (string) $forbidden->id],
        ])->assertForbidden();

        foreach ([$allowed, $forbidden] as $pivot) {
            expect($pivot->fresh()->state->getValue())->toBe('created')
                ->and($pivot->approvals()->count())->toBe(0);
        }
    });
});
