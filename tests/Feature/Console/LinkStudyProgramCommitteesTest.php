<?php

/** Transitional(program-committees): remove together with the study-programs:link-committees command. */

use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Settings\AtstovavimasSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    [$this->tenant, $this->otherTenant] = Tenant::query()->limit(2)->get()->all();
    $this->type = InstitutionType::factory()->create();
    $settings = app(AtstovavimasSettings::class);
    $settings->study_program_committee_type_ids = [$this->type->id];
    $settings->save();

    $this->committee = function (string $name, bool $active = true): Institution {
        $institution = Institution::factory()->for($this->tenant)->create(['name' => ['lt' => $name], 'is_active' => $active]);
        $institution->types()->attach($this->type);

        return $institution;
    };
    $this->program = fn (string $name, string $degree, ?Tenant $tenant = null): StudyProgram => StudyProgram::factory()
        ->forTenant($tenant ?? $this->tenant)->create(['name' => ['lt' => $name], 'degree' => $degree]);
});

test('committees are matched to programmes by name and degree', function (string $committeeName, array $expected): void {
    foreach ([['Istorija', 'BA'], ['Istorija', 'MA'], ['Politikos mokslai', 'BA'], ['Chemija', 'BA'], ['Nanomedžiagų chemija', 'BA'], ['Cheminė fizika', 'MA'], ['Ergoterapija', 'BA'], ['Kineziterapija', 'BA']] as [$name, $degree]) {
        ($this->program)($name, $degree);
    }
    ($this->program)('Istorija', 'BA', $this->otherTenant);
    $committee = ($this->committee)($committeeName);

    $this->artisan('study-programs:link-committees', ['--apply' => true])->assertSuccessful();

    expect($committee->studyPrograms->map(fn (StudyProgram $program): string => $program->getTranslation('name', 'lt').' '.$program->degree)->sort()->values()->all())->toBe($expected);
})->with([
    'both levels when none is named' => ['Istorijos SPK', ['Istorija BA', 'Istorija MA']],
    'both levels when both are named' => ['Istorija (BA ir MA) (jungtinis komitetas)', ['Istorija BA', 'Istorija MA']],
    'one level, named first' => ['(MA) Istorija', ['Istorija MA']],
    'full title with a faculty prefix' => ['VU TSPMI Politikos mokslų (BA) Studijų programos komitetas', ['Politikos mokslai BA']],
    'joint committee with degrees' => ['Chemija (BA) ir Nanomedžiagų chemija (BA) jungtinis SPK', ['Chemija BA', 'Nanomedžiagų chemija BA']],
    'joint committee without degrees' => ['Jungtinis ergoterapijos ir kineziterapijos studijų programos komitetas', ['Ergoterapija BA', 'Kineziterapija BA']],
    'part of a longer name is no match' => ['Gyvybės ir cheminė fizika (MA)', []],
    'broad committee' => ['VU TF Magistro studijų programų komitetas', []],
]);

test('a preview saves nothing, and linked programmes, ambiguous names and inactive committees are left alone', function (): void {
    $history = ($this->program)('Istorija', 'BA');
    $physics = ($this->program)('Fizika', 'BA');
    $chemistry = ($this->program)('Chemija', 'BA');
    $chosen = ($this->committee)('Kitas komitetas');
    $history->institutions()->attach($chosen);
    ($this->committee)('Istorijos SPK');
    ($this->committee)('Fizikos SPK');
    ($this->committee)('Fizika (BA ir MA) SPK', active: false);
    ($this->committee)('Chemijos SPK');
    ($this->committee)('Chemija SPK');

    $this->artisan('study-programs:link-committees')->expectsOutputToContain('Preview only')->assertSuccessful();
    expect(DB::table('institution_study_program')->count())->toBe(1);

    $this->artisan('study-programs:link-committees', ['--apply' => true])->assertSuccessful();
    expect($history->institutions()->pluck('institutions.id')->all())->toBe([$chosen->id])
        ->and($physics->institutions()->count())->toBe(1)
        ->and($chemistry->institutions()->count())->toBe(0);
});
