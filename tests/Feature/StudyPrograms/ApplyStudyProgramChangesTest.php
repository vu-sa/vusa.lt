<?php

use App\Actions\StudyPrograms\ApplyStudyProgramChanges;
use App\Actions\StudyPrograms\BuildStudyProgramChanges;
use App\Enums\DegreeEnum;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Services\StudyPrograms\StudyProgramQueries;
use App\Support\StudyPrograms\AdmissionListText;
use App\Support\StudyPrograms\OfficialStudyProgram;
use App\Support\StudyPrograms\StudyProgramSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->where('alias', 'chgf')->firstOrFail();
    $this->actor = makeUser($this->tenant);
    $this->actor->givePermissionTo(['studyPrograms.create.*', 'studyPrograms.update.*', 'studyPrograms.delete.*']);
});

test('apply preserves explicit source languages, inherits the corrected target languages and copies group notes', function (): void {
    $target = StudyProgram::factory()->forTenant($this->tenant)->withStateCode('6211CX003')->create([
        'name' => ['lt' => 'Chemija 3 gr'], 'degree' => 'MA', 'languages' => ['lt'],
    ]);
    $implicit = StudyProgram::factory()->forTenant($this->tenant)->create([
        'name' => ['lt' => 'Chemija MA 1 ir 2 gr'], 'degree' => 'BA', 'languages' => null,
    ]);
    $explicit = StudyProgram::factory()->forTenant($this->tenant)->create([
        'name' => ['lt' => 'Chemija (MA)'], 'degree' => 'MA', 'languages' => ['lt'],
    ]);
    $term = fn (StudyProgram $program) => Dutiable::factory()->withStudyProgram($program)->create(['languages' => null]);
    $keptTerm = $term($target);
    $implicitTerm = $term($implicit);
    $explicitTerm = $term($explicit);
    $updatedAt = $implicitTerm->getRawOriginal('updated_at');

    $registry = new StudyProgramSource([
        '6211CX003' => new OfficialStudyProgram('6211CX003', 'Chemija', 'Chemistry', DegreeEnum::MA, null),
    ]);
    $admission = AdmissionListText::parse("CHEMIJOS IR GEOMOKSLŲ FAKULTETAS\n1 6211CX003 Chemija (anglų k.)");
    $preview = BuildStudyProgramChanges::execute($registry, $admission, StudyProgramQueries::load());

    $counts = ApplyStudyProgramChanges::execute($this->actor, $registry, $admission, $preview->fingerprint);

    expect($counts['merged'])->toBe(2)
        ->and($keptTerm->refresh()->getTranslations('study_program_note'))->toBe(['lt' => '3 grupė', 'en' => 'Group 3'])
        ->and($keptTerm->effectiveLanguages())->toBe(['en'])
        ->and($implicitTerm->refresh()->studyPrograms->modelKeys())->toBe([$target->id])
        ->and($implicitTerm->languages)->toBeNull()
        ->and($implicitTerm->effectiveLanguages())->toBe(['en'])
        ->and($implicitTerm->getRawOriginal('updated_at'))->toBe($updatedAt)
        ->and($implicitTerm->getTranslations('study_program_note'))->toBe(['lt' => '1 ir 2 grupės', 'en' => 'Groups 1 and 2'])
        ->and($explicitTerm->refresh()->effectiveLanguages())->toBe(['lt'])
        ->and($explicitTerm->toArray()['languages'])->toBe(['lt']);
    $this->assertSoftDeleted($implicit);
    $this->assertSoftDeleted($explicit);

    $again = BuildStudyProgramChanges::execute($registry, $admission, StudyProgramQueries::load());
    expect($again->new + $again->linked + $again->changed + $again->deregistered)->toBeEmpty();
});

test('apply resolves manual links before creating and restores other codes held in the bin', function (): void {
    $legacy = StudyProgram::factory()->forTenant($this->tenant)->create(['name' => ['lt' => 'Vietinė programa']]);
    $trashed = StudyProgram::factory()->forTenant($this->tenant)->withStateCode('6211CX004')->archived()->create();
    $trashed->delete();
    $admission = AdmissionListText::parse(<<<'TEXT'
CHEMIJOS IR GEOMOKSLŲ FAKULTETAS
1 6211CX003 Chemija (vokiečių k. arba anglų k.)
2 6211CX004 Nanomedžiaga
TEXT);
    $preview = BuildStudyProgramChanges::execute(null, $admission, StudyProgramQueries::load());

    $counts = ApplyStudyProgramChanges::execute($this->actor, null, $admission, $preview->fingerprint,
        decisions: [$legacy->id => ['action' => 'link', 'state_code' => '6211CX003']],
    );

    expect($counts['new'])->toBe(0)
        ->and($counts['linked'])->toBe(1)
        ->and($counts['restored'])->toBe(1)
        ->and($legacy->refresh()->state_code)->toBe('6211CX003')
        ->and($legacy->toArray()['languages'])->toBe(['en', 'other'])
        ->and($trashed->refresh()->trashed())->toBeFalse()
        ->and($trashed->archived_at)->toBeNull();

    $again = BuildStudyProgramChanges::execute(null, $admission, StudyProgramQueries::load());
    expect($again->new + $again->linked + $again->changed + $again->deregistered)->toBeEmpty();
});

test('a new programme without a faculty waits until its unit is chosen', function (): void {
    $admission = AdmissionListText::parse("FIZIKOS FAKULTETAS\n1 6211CX005 Fizika\n---\n2 6211JX018 Politika ir medijos");
    $fingerprint = fn (): string => BuildStudyProgramChanges::execute(null, $admission, StudyProgramQueries::load())->fingerprint;

    $counts = ApplyStudyProgramChanges::execute($this->actor, null, $admission, $fingerprint());
    expect($counts['new'])->toBe(1)
        ->and(StudyProgram::query()->where('state_code', '6211JX018')->exists())->toBeFalse();

    ApplyStudyProgramChanges::execute($this->actor, null, $admission, $fingerprint(), tenants: ['6211JX018' => $this->tenant->id]);
    expect(StudyProgram::query()->where('state_code', '6211JX018')->sole()->tenant_id)->toBe($this->tenant->id);
});

test('merging an offered programme into a retired one keeps it offered', function (): void {
    $retired = StudyProgram::factory()->forTenant($this->tenant)->withStateCode('6121CX001')->archived()->create(['name' => ['lt' => 'Chemija'], 'degree' => 'BA']);
    $offered = StudyProgram::factory()->forTenant($this->tenant)->create(['name' => ['lt' => 'Chemija BA'], 'degree' => 'BA']);
    $registry = new StudyProgramSource(['6121CX001' => new OfficialStudyProgram('6121CX001', 'Chemija', null, DegreeEnum::BA, null)]);
    $preview = BuildStudyProgramChanges::execute($registry, null, StudyProgramQueries::load());
    expect($preview->linked['6121CX001']->changes)->toContain(['field' => 'offered', 'from' => 'false', 'to' => 'true']);

    ApplyStudyProgramChanges::execute($this->actor, $registry, null, $preview->fingerprint);

    expect($retired->refresh()->archived_at)->toBeNull()
        ->and($offered->refresh()->trashed())->toBeTrue();
});

test('apply refuses decisions on coded programmes even with a current fingerprint', function (): void {
    $coded = StudyProgram::factory()->forTenant($this->tenant)->withStateCode('6211CX003')->create();
    $admission = AdmissionListText::parse("CHEMIJOS IR GEOMOKSLŲ FAKULTETAS\n1 6211CX003 Chemija");
    $preview = BuildStudyProgramChanges::execute(null, $admission, StudyProgramQueries::load());

    expect(fn () => ApplyStudyProgramChanges::execute($this->actor, null, $admission, $preview->fingerprint,
        decisions: [$coded->id => ['action' => 'retire']],
    ))->toThrow(ValidationException::class)
        ->and($coded->refresh()->archived_at)->toBeNull();
});

test('apply retires deregistered programmes and leaves a skipped item alone', function (): void {
    $retiring = StudyProgram::factory()->forTenant($this->tenant)->withStateCode('6211CX003')->create();
    $skipped = StudyProgram::factory()->forTenant($this->tenant)->withStateCode('6211CX004')->create();
    $registry = new StudyProgramSource([
        '6211CX003' => new OfficialStudyProgram('6211CX003', 'Chemija', null, DegreeEnum::MA, null, '2025-01-01'),
        '6211CX004' => new OfficialStudyProgram('6211CX004', 'Nanomedžiaga', null, DegreeEnum::MA, null, '2025-01-02'),
    ]);
    $preview = BuildStudyProgramChanges::execute($registry, null, StudyProgramQueries::load());

    ApplyStudyProgramChanges::execute($this->actor, $registry, null, $preview->fingerprint,
        skipped: ['retire:'.$skipped->id],
    );

    expect($retiring->refresh()->archived_at)->not->toBeNull()
        ->and($retiring->trashed())->toBeFalse()
        ->and($skipped->refresh()->archived_at)->toBeNull();
});

test('a manual link can take the unique code held by a trashed programme', function (): void {
    $legacy = StudyProgram::factory()->forTenant($this->tenant)->create(['name' => ['lt' => 'Vietinė programa']]);
    $trashed = StudyProgram::factory()->forTenant($this->tenant)->withStateCode('6211CX003')->create();
    $trashed->delete();
    $admission = AdmissionListText::parse("CHEMIJOS IR GEOMOKSLŲ FAKULTETAS\n1 6211CX003 Chemija");
    $preview = BuildStudyProgramChanges::execute(null, $admission, StudyProgramQueries::load());

    ApplyStudyProgramChanges::execute($this->actor, null, $admission, $preview->fingerprint,
        decisions: [$legacy->id => ['action' => 'link', 'state_code' => '6211CX003']],
    );

    expect($legacy->refresh()->state_code)->toBe('6211CX003')
        ->and($trashed->refresh()->state_code)->toBeNull();
    $this->assertSoftDeleted($trashed);
});

test('combined rows can be skipped and split targets can be restored or created on demand', function (): void {
    $source = StudyProgram::factory()->for($this->tenant)->create([
        'name' => ['lt' => 'Medicina / Slauga / Magistrantai'], 'degree' => 'BA', 'languages' => ['lt'],
    ]);
    $nursing = StudyProgram::factory()->for($this->tenant)->withStateCode('6121GX002')->create([
        'name' => ['lt' => 'Slauga'], 'degree' => 'BA',
    ]);
    $nursing->delete();
    $existing = StudyProgram::factory()->for($this->tenant)->create(['languages' => ['en']]);
    $term = Dutiable::factory()->create([
        'study_program_ids' => [$existing->id, $source->id], 'study_degrees' => ['BA'],
        'updated_at' => '2024-01-02 03:04:05',
    ]);
    $registry = new StudyProgramSource([
        '6011GX001' => new OfficialStudyProgram('6011GX001', 'Medicina', null, DegreeEnum::INTEGRATED_STUDIES, null),
        '6121GX002' => new OfficialStudyProgram('6121GX002', 'Slauga', null, DegreeEnum::BA, null),
    ]);
    $preview = fn () => BuildStudyProgramChanges::execute($registry, null, StudyProgramQueries::load());
    $key = 'split:'.$source->id;

    expect($preview()->combined[$key]['state_codes'])->toBe(['6011GX001', '6121GX002'])
        ->and(ApplyStudyProgramChanges::execute($this->actor, $registry, null, $preview()->fingerprint, skipped: [$key])['split'])->toBe(0)
        ->and($source->fresh()->trashed())->toBeFalse();

    $counts = ApplyStudyProgramChanges::execute($this->actor, $registry, null, $preview()->fingerprint, skipped: ['6011GX001']);
    $medicine = StudyProgram::where('state_code', '6011GX001')->sole();

    expect($counts)->toMatchArray(['split' => 1, 'new' => 1, 'restored' => 1])
        ->and($medicine->tenant_id)->toBe($source->tenant_id)
        ->and($source->fresh()->trashed())->toBeTrue()
        ->and($term->refresh()->studyPrograms->modelKeys())->toBe([$existing->id, $medicine->id, $nursing->id])
        ->and($term->studyDegreeValues())->toBe(['BA', 'MA'])
        ->and($term->toArray()['languages'])->toBe(['lt', 'en'])
        ->and($term->getRawOriginal('updated_at'))->toBe('2024-01-02 03:04:05')
        ->and(array_sum(ApplyStudyProgramChanges::execute($this->actor, $registry, null, $preview()->fingerprint)))->toBe(0);
});

test('a split decision can use the programme linked in the same import and keep the matched specialisation', function (): void {
    $source = StudyProgram::factory()->for($this->tenant)->create(['name' => ['lt' => 'Skandinavistika (norvegų), Nežinoma'], 'degree' => 'BA']);
    $survivor = StudyProgram::factory()->for($this->tenant)->create(['name' => ['lt' => 'Vietinė programa']]);
    $term = Dutiable::factory()->withStudyProgram($source)->create();
    $registry = new StudyProgramSource([
        '6121NX001' => new OfficialStudyProgram('6121NX001', 'Skandinavistika', null, DegreeEnum::BA, null),
    ]);
    $admission = new StudyProgramSource([], aliases: [
        'Skandinavistika (norvegų)' => ['state_code' => '6121NX001', 'specialisation' => 'norvegų'],
    ]);
    $preview = BuildStudyProgramChanges::execute($registry, $admission, StudyProgramQueries::load());

    expect($preview->parts[$source->id]['unrecognised'])->toBe(['Nežinoma'])
        ->and(fn () => ApplyStudyProgramChanges::execute($this->actor, $registry, $admission, $preview->fingerprint,
            decisions: [$source->id => ['action' => 'split', 'state_codes' => ['6121NX999']]],
        ))->toThrow(ValidationException::class);

    $counts = ApplyStudyProgramChanges::execute($this->actor, $registry, $admission, $preview->fingerprint, decisions: [
        $source->id => ['action' => 'split', 'state_codes' => ['6121NX001'], 'degrees' => ['BA']],
        $survivor->id => ['action' => 'link', 'state_code' => '6121NX001'],
    ]);

    expect($counts)->toMatchArray(['split' => 1, 'linked' => 1, 'new' => 0])
        ->and($term->refresh()->studyPrograms->modelKeys())->toBe([$survivor->id])
        ->and($term->getTranslations('study_program_note'))->toBe(['lt' => 'norvegų']);
});
