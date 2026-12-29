<?php

use App\Actions\GenerateInstitutionAlias;
use App\Enums\TenantType;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SystemDutyTypes;
use App\Settings\DutyTypeSettings;
use App\Support\DutyPriority;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('running VU SA or a padalinys comes before a seat in a body, and a curator duty comes last', function (): void {
    $dutyIn = fn (Institution $institution): Duty => Duty::factory()->for($institution)->create();
    $primaryOf = function (TenantType $type): Institution {
        $tenant = Tenant::factory()->create(['type' => $type]);
        $institution = Institution::factory()->for($tenant)->create();
        $tenant->update(['primary_institution_id' => $institution->id]);

        return $institution;
    };
    $featured = InstitutionType::query()->firstWhere('slug', config('vusa.featured_institution_type'))
        ?? InstitutionType::factory()->create(['slug' => config('vusa.featured_institution_type')]);

    $vusa = $primaryOf(TenantType::Pagrindinis);
    $office = Institution::query()->firstWhere('alias', GenerateInstitutionAlias::CENTRAL_OFFICE_ALIAS)
        ?? Institution::factory()->for($vusa->tenant)->create(['alias' => GenerateInstitutionAlias::CENTRAL_OFFICE_ALIAS]);
    $unit = $primaryOf(TenantType::Padalinys);
    $body = Institution::factory()->for($vusa->tenant)->create();
    $body->types()->attach($featured);
    $curators = DutyType::factory()->create();
    app(DutyTypeSettings::class)->fill(['curator_type_id' => $curators->id])->save();
    app(SystemDutyTypes::class)->flush();

    $duties = [
        'president' => $dutyIn($vusa),
        'office' => $dutyIn($office),
        'unit' => $dutyIn($unit),
        'club' => $dutyIn($primaryOf(TenantType::Pkp)),
        'body' => $dutyIn($body),
        'representative' => $dutyIn(Institution::factory()->for($unit->tenant)->create()),
        'curator' => $dutyIn($unit),
    ];
    $duties['curator']->types()->attach($curators);

    $user = User::factory()->create();
    foreach (array_reverse($duties) as $duty) {
        $user->duties()->attach($duty, ['start_date' => now()->subYear()]);
    }

    $sorted = DutyPriority::sort($user->current_duties()->with(DutyPriority::RELATIONS)->get());

    expect($sorted->pluck('id')->all())->toBe(array_values(array_map(fn (Duty $duty): string => $duty->id, $duties)));
});
