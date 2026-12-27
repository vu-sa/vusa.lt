<?php

use App\Actions\StudyPrograms\ApplyStudyProgramChanges;
use App\Actions\StudyPrograms\BuildStudyProgramChanges;
use App\Enums\DegreeEnum;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\User;
use App\Services\StudyPrograms\StudyProgramQueries;
use App\Support\StudyPrograms\AdmissionListText;
use App\Support\StudyPrograms\OfficialStudyProgram;
use App\Support\StudyPrograms\StudyProgramSource;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('the comparison classifies coded rows, name matches, absences and restored programmes', function (): void {
    $tenant = Tenant::query()->where('alias', 'chgf')->firstOrFail();
    $other = Tenant::query()->where('alias', 'ff')->firstOrFail();
    $program = fn (string $name, ?string $code = null, ?Tenant $owner = null) => StudyProgram::factory()
        ->forTenant($owner ?? $tenant)->create(['name' => ['lt' => $name], 'state_code' => $code, 'degree' => 'BA']);
    $coded = $program('Geologija', '6211CX009');
    $group = $program('Geologija (MA) 1 ir 2 gr');
    $chemistry = $program('Chemija');
    $wrongTenant = $program('Farmacinė chemija', owner: $other);
    $absent = $program('Kartografija', '6211CX013');
    $closed = $program('Klimato sistemos studijos', '6211CX012');
    $restored = $program('Nanomedžiaga', '6211CX004');
    $restored->delete();
    $unchanged = $program('Ekonomika', '6121CX007');
    $unchanged->update(['languages' => ['lt']]);
    $returning = $program('Tvari chemija', '6211CX010');
    $returning->forceFill(['archived_at' => now()])->save();
    $admission = AdmissionListText::parse(<<<'TEXT'
CHEMIJOS IR GEOMOKSLŲ FAKULTETAS
1 6211CX003 Chemija
2 6121CX001 Chemija
3 6211CX009 Geologija
4 6211FX020 Farmacinė chemija
5 6211CX004 Nanomedžiaga
6 6121CX007 Ekonomika
7 6211CX010 Tvari chemija
TEXT);
    $registry = new StudyProgramSource([
        '6211CX012' => new OfficialStudyProgram('6211CX012', 'Klimato sistemos studijos', null, DegreeEnum::MA, null, '2025-05-01'),
    ]);

    $result = BuildStudyProgramChanges::execute($registry, $admission, StudyProgramQueries::load());

    expect($result->linked['6211CX009']->programIds)->toBe([$coded->id, $group->id])
        ->and($result->undecided[$chemistry->id])->toBe(['6121CX001', '6211CX003'])
        ->and($result->undecided[$wrongTenant->id])->toBeEmpty()
        ->and($result->notListed)->toBe([$absent->id])
        ->and($result->deregistered)->toHaveKey('retire:'.$closed->id)
        ->and($result->changed['6211CX010']->changes)->toContain(['field' => 'offered', 'from' => 'false', 'to' => 'true'])
        ->and($result->unchangedCount)->toBe(1)
        ->and($result->new['6211CX004']->restores)->toBeTrue()
        ->and($result->new['6211FX020']->restores)->toBeFalse();
});

test('a deregistered namesake does not make an active match unclear', function (): void {
    $program = StudyProgram::factory()->forTenant(Tenant::query()->where('alias', 'evaf')->firstOrFail())
        ->create(['name' => ['lt' => 'Apskaita ir auditas'], 'degree' => 'BA']);
    $registry = new StudyProgramSource([
        '62103S103' => new OfficialStudyProgram('62103S103', 'Apskaita ir auditas', null, DegreeEnum::MA, null, '2012-05-01'),
        '6121LX073' => new OfficialStudyProgram('6121LX073', 'Apskaita ir auditas', null, DegreeEnum::BA, null),
    ]);

    $result = BuildStudyProgramChanges::execute($registry, null, StudyProgramQueries::load());

    expect($result->linked['6121LX073']->programIds)->toBe([$program->id])
        ->and($result->undecided)->not->toHaveKey($program->id);
});

test('namesakes in two units are not merged when the source gives no faculty', function (): void {
    $rows = collect(['evaf', 'knf'])->map(fn (string $alias) => StudyProgram::factory()
        ->forTenant(Tenant::query()->where('alias', $alias)->firstOrFail())->create(['name' => ['lt' => 'Vadyba'], 'degree' => 'BA']));
    $registry = new StudyProgramSource(['6121LX017' => new OfficialStudyProgram('6121LX017', 'Vadyba', null, DegreeEnum::BA, null)]);

    $result = BuildStudyProgramChanges::execute($registry, null, StudyProgramQueries::load());

    expect($result->linked)->toBeEmpty()
        ->and($result->undecided)->toMatchArray([$rows[0]->id => ['6121LX017'], $rows[1]->id => ['6121LX017']]);
});

test('an unmarked bachelor programme does not become a master programme by itself', function (): void {
    $tenant = Tenant::query()->where('alias', 'fsf')->firstOrFail();
    $unmarked = StudyProgram::factory()->forTenant($tenant)->create(['name' => ['lt' => 'Psichologija'], 'degree' => 'BA']);
    $marked = StudyProgram::factory()->forTenant($tenant)->create(['name' => ['lt' => 'Sociologija MA'], 'degree' => 'BA']);
    $admission = AdmissionListText::parse("FILOSOFIJOS FAKULTETAS\n1 6211JX001 Psichologija\n2 6211JX024 Sociologija");

    $result = BuildStudyProgramChanges::execute(null, $admission, StudyProgramQueries::load());

    expect($result->undecided)->toBe([$unmarked->id => ['6211JX001']])
        ->and($result->linked['6211JX024']->programIds)->toBe([$marked->id]);
});

test('a list-only update does not replace the name of a coded programme', function (): void {
    $tenant = Tenant::query()->where('alias', 'filf')->firstOrFail();
    StudyProgram::factory()->forTenant($tenant)->withStateCode('6211NX017')->create([
        'name' => ['lt' => 'Anglistika ir anglų kalbos studijos', 'en' => 'English Studies'],
        'degree' => 'MA',
    ]);
    $admission = AdmissionListText::parse("FILOLOGIJOS FAKULTETAS\n1 6211NX017 Anglistika (anglų k.)");

    $result = BuildStudyProgramChanges::execute(null, $admission, StudyProgramQueries::load());

    expect($result->changed['6211NX017']->changes)->toBe([
        ['field' => 'languages', 'from' => null, 'to' => 'en'],
    ])->and($result->notListed)->toBeEmpty();
});

test('a stored master programme is not split into its bachelor namesake', function (): void {
    $tenant = Tenant::query()->where('alias', 'evaf')->firstOrFail();
    $program = StudyProgram::factory()->forTenant($tenant)->create([
        'name' => ['lt' => 'Vadyba'],
        'degree' => 'MA',
    ]);
    $duty = Duty::factory()->for(Institution::factory()->for($tenant))->create();
    $terms = collect(range(1, 3))->map(fn () => Dutiable::factory()->forDuty($duty)->forUser(User::factory()->create())->create([
        'study_program_ids' => [$program->id],
    ]));

    $registry = new StudyProgramSource([
        '6121LX017' => new OfficialStudyProgram('6121LX017', 'Vadyba', null, DegreeEnum::BA, null),
    ]);

    $result = BuildStudyProgramChanges::execute($registry, null, StudyProgramQueries::load());

    expect($result->combined)->not->toHaveKey('split:'.$program->id)
        ->and($result->parts)->not->toHaveKey($program->id)
        ->and($result->undecided)->toHaveKey($program->id, []);

    ApplyStudyProgramChanges::execute(makeAdminUser($tenant), $registry, null, $result->fingerprint);

    expect($program->fresh()->trashed())->toBeFalse();
    foreach ($terms as $term) {
        expect($term->fresh()->studyPrograms->modelKeys())->toBe([$program->id]);
    }
});

test('real combined entries still split when a stored degree is present', function (): void {
    $tenant = Tenant::query()->where('alias', 'evaf')->firstOrFail();
    $baCombined = StudyProgram::factory()->forTenant($tenant)->create([
        'name' => ['lt' => 'Ekonomika / Vadyba'],
        'degree' => 'BA',
    ]);
    $maCombined = StudyProgram::factory()->forTenant($tenant)->create([
        'name' => ['lt' => 'Ekonomika / Vadyba'],
        'degree' => 'MA',
    ]);
    $registry = new StudyProgramSource([
        '6121LX017' => new OfficialStudyProgram('6121LX017', 'Vadyba', null, DegreeEnum::BA, null),
        '6121LX018' => new OfficialStudyProgram('6121LX018', 'Ekonomika', null, DegreeEnum::BA, null),
        '6211LX017' => new OfficialStudyProgram('6211LX017', 'Vadyba', null, DegreeEnum::MA, null),
        '6211LX018' => new OfficialStudyProgram('6211LX018', 'Ekonomika', null, DegreeEnum::MA, null),
    ]);

    $result = BuildStudyProgramChanges::execute($registry, null, StudyProgramQueries::load());

    expect($result->combined['split:'.$baCombined->id]['state_codes'] ?? null)->toBe(['6121LX018', '6121LX017'])
        ->and($result->combined['split:'.$maCombined->id]['state_codes'] ?? null)->toBe(['6211LX018', '6211LX017']);
});
