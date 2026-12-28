<?php

use App\Models\Duty;
use App\Models\DutyName;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->firstOrFail();
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->duty = Duty::factory()->for($this->institution)->create(['name' => ['lt' => 'Studentų atstovas', 'en' => 'Student representative']]);
    $this->term = fn (Duty $duty, string $name, string $start, ?string $end): Dutiable => Dutiable::factory()->forDuty($duty)->create([
        'dutiable_id' => User::factory()->create(['name' => $name])->id, 'start_date' => $start, 'end_date' => $end,
    ]);
});

test('ended terms are listed by duty, newest first, under the name used then', function (): void {
    $older = Duty::factory()->for($this->institution)->archived()->create();
    DutyName::query()->create(['duty_id' => $this->duty->id, 'name' => ['lt' => 'Komiteto narys', 'en' => 'Committee member'], 'used_until' => '2023-06-30']);
    ($this->term)($older, 'Seniausias', '2019-01-01', '2020-01-01');
    ($this->term)($this->duty, 'Ankstesnis', '2022-07-01', '2023-06-30');
    ($this->term)($this->duty, 'Paskutinis', '2023-07-01', '2024-06-30');
    ($this->term)($this->duty, 'Dabartinis', '2024-07-01', null);
    ($this->term)($this->duty, 'Paskutinė diena', '2024-07-01', today()->toDateString());
    $this->institution->forceFill(['archived_at' => now()])->save();

    asUser(makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant))->get(route('institutions.show', $this->institution))
        ->assertInertia(fn (Assert $page) => $page->missing('pastMembers')->reloadOnly('pastMembers', fn (Assert $reload) => $reload
            ->has('pastMembers', 2)
            ->has('pastMembers.0.terms', 2)
            ->where('pastMembers.0.terms.0.name', 'Paskutinis')
            ->where('pastMembers.0.terms.0.duty_name', null)
            ->where('pastMembers.0.terms.1.name', 'Ankstesnis')
            ->where('pastMembers.0.terms.1.duty_name', 'Komiteto narys')
            ->where('pastMembers.1.id', $older->id)));
});

test('a reader of the public face gets no past members', function (): void {
    ($this->term)($this->duty, 'Ankstesnis', '2022-07-01', '2023-06-30');
    $outsider = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail());

    asUser($outsider)->get(route('institutions.show', $this->institution))
        ->assertInertia(fn (Assert $page) => $page->where('readOnly', true)
            ->reloadOnly('pastMembers', fn (Assert $reload) => $reload->where('pastMembers', [])));
});
