<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Duties\DutyPanelPresenter;
use App\Services\Duties\DutyPresenter;
use App\Services\Duties\LastDutyMembers;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->firstOrFail();
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->makeDuty = fn (): Duty => Duty::factory()->for($this->institution)->create();
    $this->term = fn (Duty $duty, string $name, string $start, ?string $end): Dutiable => Dutiable::factory()->forDuty($duty)->create([
        'dutiable_id' => User::factory()->create(['name' => $name])->id, 'start_date' => $start, 'end_date' => $end,
    ]);
    $this->lastNames = fn (Duty $duty): array => array_column(LastDutyMembers::for(collect([$duty]))[$duty->id] ?? [], 'name');
    $this->manager = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $this->outsider = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail());
});

test('everyone who left on the latest last day is named', function (): void {
    $duty = ($this->makeDuty)();
    ($this->term)($duty, 'Ankstesnis', '2022-07-01', '2023-06-30');
    ($this->term)($duty, 'Pirmas', '2023-07-01', '2024-06-30');
    ($this->term)($duty, 'Antras', '2024-01-01', '2024-06-30');

    expect(($this->lastNames)($duty))->toEqualCanonicalizing(['Pirmas', 'Antras'])
        ->and(LastDutyMembers::for(collect([$duty]))[$duty->id][0]['end_date'])->toBe('2024-06-30');
});

test('a duty someone still holds, today being the last day included, has no last member', function (?string $end): void {
    $duty = ($this->makeDuty)();
    ($this->term)($duty, 'Ankstesnis', '2022-07-01', '2023-06-30');
    ($this->term)($duty, 'Dabartinis', '2024-07-01', $end);

    expect(($this->lastNames)($duty))->toBe([]);
})->with([
    'open' => null,
    'last day today' => fn () => today()->toDateString(),
]);

test('an upcoming member leaves the last one shown, and a never held duty has none', function (): void {
    $duty = ($this->makeDuty)();
    ($this->term)($duty, 'Ankstesnis', '2022-07-01', '2023-06-30');
    ($this->term)($duty, 'Būsimas', today()->addMonth()->toDateString(), null);

    expect(($this->lastNames)($duty))->toBe(['Ankstesnis'])
        ->and(($this->lastNames)(($this->makeDuty)()))->toBe([]);
});

test('the institution page names the last member to full readers only', function (): void {
    ($this->term)(($this->makeDuty)(), 'Ankstesnis', '2022-07-01', '2023-06-30');
    $names = fn (Assert $page, array $expected) => $page
        ->where('overviewDuties.0.last_members', fn ($members) => collect($members)->pluck('name')->all() === $expected)
        ->reloadOnly('duties', fn (Assert $reload) => $reload
            ->where('duties.0.last_members', fn ($members) => collect($members)->pluck('name')->all() === $expected));

    asUser($this->manager)->get(route('institutions.show', $this->institution))->assertInertia(fn (Assert $page) => $names($page, ['Ankstesnis']));
    asUser($this->outsider)->get(route('institutions.show', $this->institution))->assertInertia(fn (Assert $page) => $names($page->where('readOnly', true), []));
});

test('duty rows and sibling duties name the last member only to who may view the duty', function (): void {
    $duty = ($this->makeDuty)();
    ($this->term)($duty, 'Ankstesnis', '2022-07-01', '2023-06-30');
    $sibling = ($this->makeDuty)();

    expect(DutyPresenter::indexRows(collect([$duty]), $this->manager)[0]['last_members'])->toHaveCount(1)
        ->and(DutyPresenter::indexRows(collect([$duty]), $this->outsider)[0]['last_members'])->toBe([])
        ->and(DutyPanelPresenter::otherDuties($sibling, $this->manager)[0]['last_members'])->toHaveCount(1)
        ->and(DutyPanelPresenter::otherDuties($sibling, $this->outsider)[0]['last_members'])->toBeEmpty();
});

test('the institution preview names the last representatives once nobody serves', function (): void {
    $duty = ($this->makeDuty)();
    ($this->term)($duty, 'Ankstesnis', '2022-07-01', '2023-06-30');
    $url = route('api.v1.admin.institutions.preview', $this->institution);

    asUser($this->manager)->getJson($url)->assertOk()->assertJsonPath('data.last_representatives.0.name', 'Ankstesnis');

    ($this->term)($duty, 'Dabartinis', '2024-07-01', null);
    asUser($this->manager)->getJson($url)->assertOk()->assertJsonPath('data.last_representatives', []);
});

test('the number of queries does not grow with the number of duties', function (): void {
    $duties = collect(range(1, 4))->map(function (int $number): Duty {
        $duty = ($this->makeDuty)();
        ($this->term)($duty, "Narys {$number}", '2022-07-01', '2023-06-30');

        return $duty;
    });
    DB::enableQueryLog();

    expect(LastDutyMembers::for($duties))->toHaveCount(4)
        ->and(DB::getQueryLog())->toHaveCount(2);
});
