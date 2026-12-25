<?php

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $this->tenant);
    $this->targetUser = makeUser($this->tenant);
});

describe('user update authorization with singleton authorizer', function (): void {
    test('coordinator can view edit page for user in same tenant', function (): void {
        asUser($this->admin)
            ->get(route('users.edit', $this->targetUser))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/People/EditUser')
            );
    });

    test('coordinator can update user in same tenant', function (): void {
        $response = asUser($this->admin)
            ->patch(route('users.update', $this->targetUser), [
                'name' => $this->targetUser->name,
                'email' => $this->targetUser->email,
                'phone' => '+370 600 00001',
                'current_duties' => [],
            ]);

        $response->assertRedirect();
        expect($this->targetUser->fresh()->phone)->toBe('+370 600 00001');
    });

    test('edit then update in same session succeeds with cached authorizer', function (): void {
        $admin = asUser($this->admin);

        // First request — edit page (policy check caches permissions)
        $admin->get(route('users.edit', $this->targetUser))
            ->assertStatus(200);

        // Second request — update (should succeed using cached permissions)
        $response = $admin->patch(route('users.update', $this->targetUser), [
            'name' => $this->targetUser->name,
            'email' => $this->targetUser->email,
            'phone' => '+370 600 00002',
            'current_duties' => [],
        ]);

        $response->assertRedirect();
        expect($this->targetUser->fresh()->phone)->toBe('+370 600 00002');
    });

    test('coordinator cannot update user in different tenant', function (): void {
        $otherTenant = Tenant::factory()->create(['type' => 'padalinys']);
        $otherUser = makeUser($otherTenant);

        asUser($this->admin)
            ->patch(route('users.update', $otherUser), [
                'name' => 'Should Not Work',
                'email' => $otherUser->email,
                'current_duties' => [],
            ])
            ->assertStatus(403);
    });

    test('normal user cannot update any user', function (): void {
        $normalUser = makeUser($this->tenant);

        asUser($normalUser)
            ->patch(route('users.update', $this->targetUser), [
                'name' => 'Should Not Work',
                'email' => $this->targetUser->email,
                'current_duties' => [],
            ])
            ->assertStatus(403);
    });

    test('multiple edit-update cycles succeed with same session', function (): void {
        $admin = asUser($this->admin);
        $secondUser = makeUser($this->tenant);

        // First cycle — edit + update user 1
        $admin->get(route('users.edit', $this->targetUser))->assertStatus(200);
        $admin->patch(route('users.update', $this->targetUser), [
            'name' => $this->targetUser->name,
            'email' => $this->targetUser->email,
            'phone' => '+370 600 00003',
            'current_duties' => [],
        ])->assertRedirect();

        // Second cycle — edit + update user 2
        $admin->get(route('users.edit', $secondUser))->assertStatus(200);
        $admin->patch(route('users.update', $secondUser), [
            'name' => $secondUser->name,
            'email' => $secondUser->email,
            'phone' => '+370 600 00004',
            'current_duties' => [],
        ])->assertRedirect();

        expect($this->targetUser->fresh()->phone)->toBe('+370 600 00003')
            ->and($secondUser->fresh()->phone)->toBe('+370 600 00004');
    });
});
