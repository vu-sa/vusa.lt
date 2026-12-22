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
        ->and($implicitTerm->refresh()->study_program_id)->toBe($target->id)
        ->and($implicitTerm->languages)->toBeNull()
        ->and($implicitTerm->effectiveLanguages())->toBe(['en'])
        ->and($implicitTerm->getRawOriginal('updated_at'))->toBe($updatedAt)
        ->and($implicitTerm->getTranslations('study_program_note'))->toBe(['lt' => '1 ir 2 grupės', 'en' => 'Groups 1 and 2'])
        ->and($explicitTerm->refresh()->effectiveLanguages())->toBe(['lt'])
        ->and($explicitTerm->toArray()['languages'])->toBe(['lt']);
    $this->assertSoftDeleted($implicit);
    $this->assertSoftDeleted($explicit);

    $again = BuildStudyProgramChanges::execute($registry, $admission, StudyProgramQueries::load());
    expect($again->new + $again->linked + $again->changed + $again->deregistered)->toBe([]);
});

test('apply resolves manual links before creating and restores other codes held in the bin', function (): void {
    $legacy = StudyProgram::factory()->forTenant($this->tenant)->create(['name' => ['lt' => 'Vietinė programa']]);
    $trashed = StudyProgram::factory()->forTenant($this->tenant)->withStateCode('6211CX004')->retired()->create();
    $trashed->delete();
    $admission = AdmissionListText::parse(<<<'TEXT'
CHEMIJOS IR GEOMOKSLŲ FAKULTETAS
1 6211CX003 Chemija (vokiečių k. arba anglų k.)
2 6211CX004 Nanomedžiaga
TEXT);
    $preview = BuildStudyProgramChanges::execute(null, $admission, StudyProgramQueries::load());

    $counts = ApplyStudyProgramChanges::execute($this->actor, null, $admission, $preview->fingerprint,
        decisions: [$legacy->id => ['action' => 'link', 'state_code' => '6211CX003']],
        languages: ['6211CX003' => ['en']],
    );

    expect($counts['new'])->toBe(0)
        ->and($counts['linked'])->toBe(1)
        ->and($counts['restored'])->toBe(1)
        ->and($legacy->refresh()->state_code)->toBe('6211CX003')
        ->and($legacy->toArray()['languages'])->toBe(['en'])
        ->and($trashed->refresh()->trashed())->toBeFalse()
        ->and($trashed->retired_at)->toBeNull();

    $again = BuildStudyProgramChanges::execute(null, $admission, StudyProgramQueries::load());
    expect($again->new + $again->linked + $again->changed + $again->deregistered)->toBe([]);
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
    $retired = StudyProgram::factory()->forTenant($this->tenant)->withStateCode('6121CX001')->retired()->create(['name' => ['lt' => 'Chemija'], 'degree' => 'BA']);
    $offered = StudyProgram::factory()->forTenant($this->tenant)->create(['name' => ['lt' => 'Chemija BA'], 'degree' => 'BA']);
    $registry = new StudyProgramSource(['6121CX001' => new OfficialStudyProgram('6121CX001', 'Chemija', null, DegreeEnum::BA, null)]);
    $preview = BuildStudyProgramChanges::execute($registry, null, StudyProgramQueries::load());
    expect($preview->linked['6121CX001']->changes)->toContain(['field' => 'offered', 'from' => 'false', 'to' => 'true']);

    ApplyStudyProgramChanges::execute($this->actor, $registry, null, $preview->fingerprint);

    expect($retired->refresh()->retired_at)->toBeNull()
        ->and($offered->refresh()->trashed())->toBeTrue();
});

test('apply refuses decisions on coded programmes even with a current fingerprint', function (): void {
    $coded = StudyProgram::factory()->forTenant($this->tenant)->withStateCode('6211CX003')->create();
    $admission = AdmissionListText::parse("CHEMIJOS IR GEOMOKSLŲ FAKULTETAS\n1 6211CX003 Chemija");
    $preview = BuildStudyProgramChanges::execute(null, $admission, StudyProgramQueries::load());

    expect(fn () => ApplyStudyProgramChanges::execute($this->actor, null, $admission, $preview->fingerprint,
        decisions: [$coded->id => ['action' => 'retire']],
    ))->toThrow(ValidationException::class);

    expect($coded->refresh()->retired_at)->toBeNull();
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

    expect($retiring->refresh()->retired_at)->not->toBeNull()
        ->and($retiring->trashed())->toBeFalse()
        ->and($skipped->refresh()->retired_at)->toBeNull();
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
