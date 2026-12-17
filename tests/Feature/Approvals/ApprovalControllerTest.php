<?php

use App\Enums\ApprovalDecision;
use App\Models\Approval;
use App\Models\Pivots\ReservationResource;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\Tenant;
use App\Services\ApprovalService;
use App\Support\MorphMap;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);

    $this->resourceManager = makeUser($this->tenant);
    $this->resourceManager->duties()->first()->assignRole('Išteklių administratorius');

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
                'decision' => 'maybe',
                'step' => 1,
            ])
            ->assertSessionHasErrors('decision');
    });
});

describe('ApprovalController@bulkStore', function (): void {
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
                'decision' => 'approved',
                'step' => 1,
            ])
            ->assertRedirect();

        // Only the first one should be approved (from same tenant)
        expect(Approval::where('decision', ApprovalDecision::Approved)->count())->toBe(1);
    });
});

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
    test('resource manager can undo each approved lifecycle step and keeps the audit trail', function (): void {
        for ($step = 0; $step < 3; $step++) {
            asUser($this->resourceManager)
                ->post(route('approvals.store'), [
                    'approvable_type' => 'reservation_resource',
                    'approvable_id' => (string) $this->reservationResource->id,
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
            'approvable_type' => 'reservation_resource', 'approvable_ids' => $ids,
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
            'decision' => 'approved',
            'step' => 1,
        ]);

        $referrer = route('reservations.show', $this->reservation);
        $client = $inertia ? asUserWithInertia($this->user) : asUser($this->user);

        $response = $client->from($referrer)
            ->post(route('approvals.backtrack'), [
                'approvable_type' => 'reservation_resource',
                'approvable_ids' => [(string) $this->reservationResource->id],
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
