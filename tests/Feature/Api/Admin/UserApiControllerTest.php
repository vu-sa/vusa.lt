<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withSession(['lang' => 'lt']);
    $this->tenant = Tenant::query()->firstOrFail();
    $this->otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
    $this->coordinator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $this->member = makeUser($this->tenant);
});

describe('user card endpoint', function (): void {
    test('returns one current duty and the active duty count without personal contact data', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create([
            'name' => ['lt' => 'Matematikos ir informatikos fakulteto taryba', 'en' => 'MIF Council'],
            'short_name' => ['lt' => 'MIF taryba', 'en' => 'MIF Council'],
        ]);

        $olderDuty = Duty::factory()->for($institution)->create(['name' => ['lt' => 'Senesnė pareigybė', 'en' => 'Older duty']]);
        $newestDuty = Duty::factory()->for($institution)->create(['name' => ['lt' => 'Studentų atstovas', 'en' => 'Student representative']]);
        $endedDuty = Duty::factory()->for($institution)->create(['name' => ['lt' => 'Pasibaigusi pareigybė', 'en' => 'Ended duty']]);
        $futureDuty = Duty::factory()->for($institution)->create(['name' => ['lt' => 'Būsima pareigybė', 'en' => 'Future duty']]);

        $target = User::factory()->create([
            'email' => 'secret-card@vusa.lt',
            'phone' => '+37061234567',
            'last_action' => now()->subMinute(),
            'pronouns' => ['lt' => 'ji/jos', 'en' => 'she/her'],
        ]);

        $target->duties()->attach($olderDuty, [
            'start_date' => now()->subMonths(6)->toDateString(),
            'end_date' => null,
            'use_original_duty_name' => false,
        ]);
        $target->duties()->attach($newestDuty, [
            'start_date' => now()->subWeek()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'use_original_duty_name' => true,
        ]);
        $target->duties()->attach($endedDuty, [
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]);
        $target->duties()->attach($futureDuty, [
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => null,
        ]);

        asUser($this->coordinator)
            ->getJson(route('api.v1.admin.users.photo', $target))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.image', null)
            ->assertJsonPath('data.current_duties_count', 2)
            ->assertJsonPath('data.current_duty', [
                'name' => 'Studentų atstovas',
                'use_original_duty_name' => true,
                'institution' => 'MIF taryba',
                'pronouns' => ['lt' => 'ji/jos', 'en' => 'she/her'],
            ])
            ->assertJsonMissingPath('data.email')
            ->assertJsonMissingPath('data.phone')
            ->assertJsonMissingPath('data.last_action')
            ->assertDontSee('secret-card@vusa.lt')
            ->assertDontSee('+37061234567')
            ->assertDontSee('Pasibaigusi pareigybė')
            ->assertDontSee('Būsima pareigybė');
    });

    test('returns null current duty and zero count when only ended or future duties exist', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create();
        $endedDuty = Duty::factory()->for($institution)->create();
        $futureDuty = Duty::factory()->for($institution)->create();
        $target = User::factory()->create();

        $target->duties()->attach($endedDuty, [
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]);
        $target->duties()->attach($futureDuty, [
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => null,
        ]);

        asUser($this->coordinator)
            ->getJson(route('api.v1.admin.users.photo', $target))
            ->assertOk()
            ->assertJsonPath('data.current_duty', null)
            ->assertJsonPath('data.current_duties_count', 0);
    });

    test('keeps query count constant regardless of how many current duties the user holds', function (): void {
        $target = User::factory()->create();
        $attachDuty = function () use ($target): void {
            $duty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
            $target->duties()->attach($duty, ['start_date' => now()->subMonth()->toDateString()]);
        };

        $attachDuty();
        $url = route('api.v1.admin.users.photo', $target);

        $countQueries = function () use ($url): int {
            asUser($this->coordinator)->getJson($url)->assertOk();
            DB::enableQueryLog();
            try {
                asUser($this->coordinator)->getJson($url)->assertOk();

                return count(DB::getQueryLog());
            } finally {
                DB::disableQueryLog();
                DB::flushQueryLog();
            }
        };

        $withOne = $countQueries();
        for ($index = 0; $index < 4; $index++) {
            $attachDuty();
        }

        expect($countQueries())->toBe($withOne);
    });

    test('forbids viewers without permission or from another tenant', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create();
        $duty = Duty::factory()->for($institution)->create();
        $target = User::factory()->create();
        $target->duties()->attach($duty, ['start_date' => now()->subMonth()->toDateString()]);

        $otherCoordinator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->otherTenant);

        $this->getJson(route('api.v1.admin.users.photo', $target))->assertUnauthorized();
        asUser($this->member)->getJson(route('api.v1.admin.users.photo', $target))->assertForbidden();
        asUser($otherCoordinator)->getJson(route('api.v1.admin.users.photo', $target))->assertForbidden();
    });
});
