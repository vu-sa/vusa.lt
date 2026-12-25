<?php

use App\Models\InstitutionType;
use App\Models\InstitutionTypeLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

test('only a main-to-units self-link for a type offering staff evaluations is seeded', function (): void {
    $offered = InstitutionType::factory()->create(['extra_attributes' => ['agenda_templates' => ['staff_evaluation']]]);
    $other = InstitutionType::factory()->create();
    $pair = ['source_type_id' => $offered->id, 'target_type_id' => $offered->id];
    $matched = InstitutionTypeLink::factory()->crossTenant()->create($pair);
    $sameTenant = InstitutionTypeLink::factory()->create($pair);
    $differentTypes = InstitutionTypeLink::factory()->crossTenant()->create([
        ...$pair, 'target_type_id' => $other->id,
    ]);
    $notOffered = InstitutionTypeLink::factory()->crossTenant()->create([
        'source_type_id' => $other->id, 'target_type_id' => $other->id,
    ]);
    $updatedAt = '2026-01-01 12:00:00';
    DB::table('institution_type_links')->where('id', $matched->id)->update(['updated_at' => $updatedAt]);

    $migration = require database_path('migrations/2026_12_25_000200_seed_staff_evaluation_passes.php');
    $migration->up();

    expect($matched->refresh()->passes)->toBe(['staff_evaluation' => ['position' => ['professor', 'chief_researcher']]])
        ->and($matched->getRawOriginal('updated_at'))->toBe($updatedAt)
        ->and($sameTenant->refresh()->passes)->toBeNull()
        ->and($differentTypes->refresh()->passes)->toBeNull()
        ->and($notOffered->refresh()->passes)->toBeNull();

    $migration->down();

    expect($matched->refresh()->passes)->toBeNull()
        ->and($matched->getRawOriginal('updated_at'))->toBe($updatedAt);
});
