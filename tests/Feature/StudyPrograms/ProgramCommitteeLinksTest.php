<?php

use App\Actions\StudyPrograms\SplitStudyProgram;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Services\StudyPrograms\ProgramCommitteePresenter;
use App\Services\SystemDutyTypes;
use App\Settings\AtstovavimasSettings;
use App\Settings\DutyTypeSettings;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    [$this->tenant, $this->otherTenant] = Tenant::query()->limit(2)->get()->all();
    $this->coordinator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

    $root = InstitutionType::factory()->create();
    $this->committeeType = InstitutionType::factory()->create(['parent_id' => $root->id]);
    $settings = app(AtstovavimasSettings::class);
    $settings->study_program_committee_type_ids = [$root->id];
    $settings->save();

    $this->committee = function (Tenant $tenant, string $name = 'Komitetas'): Institution {
        $institution = Institution::factory()->for($tenant)->create(['name' => ['lt' => $name, 'en' => $name], 'is_active' => true]);
        $institution->types()->attach($this->committeeType);

        return $institution;
    };
    $this->program = fn (Tenant $tenant, string $name = 'Fizika', string $degree = 'BA'): StudyProgram => StudyProgram::factory()->forTenant($tenant)
        ->create(['name' => ['lt' => $name, 'en' => $name], 'degree' => $degree, 'languages' => ['lt']]);
    $this->programPayload = fn (StudyProgram $program, array $committeeIds): array => [
        'name' => $program->getTranslations('name'), 'degree' => $program->degree, 'tenant_id' => $program->tenant_id, 'committee_ids' => $committeeIds,
    ];
    $this->institutionPayload = fn (Institution $institution, array $programIds): array => [
        'name' => $institution->getTranslations('name'), 'short_name' => ['lt' => 'K'], 'alias' => $institution->alias,
        'tenant_id' => $institution->tenant_id, 'types' => [$this->committeeType->id], 'study_program_ids' => $programIds,
    ];
});

describe('study programme form', function (): void {
    test('a coordinator links, keeps and removes committees of their padalinys', function (): void {
        $program = ($this->program)($this->tenant);
        [$first, $second] = [($this->committee)($this->tenant), ($this->committee)($this->tenant)];

        asUser($this->coordinator)->patch(route('studyPrograms.update', $program), ($this->programPayload)($program, [$first->id, $second->id]))->assertSessionHasNoErrors();
        expect($program->institutions()->count())->toBe(2);

        asUser($this->coordinator)->patch(route('studyPrograms.update', $program), ($this->programPayload)($program, [$second->id]))->assertSessionHasNoErrors();
        expect($program->institutions()->pluck('institutions.id')->all())->toBe([$second->id]);

        asUser($this->coordinator)->patch(route('studyPrograms.update', $program), Arr::except(($this->programPayload)($program, []), 'committee_ids'));
        expect($program->institutions()->count())->toBe(1);
    });

    test('a new programme is saved with its committees', function (): void {
        $committee = ($this->committee)($this->tenant);

        asUser($this->coordinator)->post(route('studyPrograms.store'), [
            'name' => ['lt' => 'Nauja', 'en' => 'New'], 'degree' => 'BA', 'tenant_id' => $this->tenant->id, 'committee_ids' => [$committee->id],
        ])->assertSessionHasNoErrors();

        expect($committee->studyPrograms()->sole()->getTranslation('name', 'lt'))->toBe('Nauja');
    });

    test('a foreign committee and an institution of another type cannot be added', function (): void {
        $program = ($this->program)($this->tenant);
        $plain = Institution::factory()->for($this->tenant)->create();

        asUser($this->coordinator)->patch(route('studyPrograms.update', $program), ($this->programPayload)($program, [
            ($this->committee)($this->otherTenant)->id, $plain->id,
        ]))->assertSessionHasErrors(['committee_ids.0', 'committee_ids.1']);
        expect($program->institutions()->count())->toBe(0);
    });

    test('an existing foreign link and a link to a trashed committee survive a save', function (): void {
        $program = ($this->program)($this->tenant);
        [$foreign, $trashed] = [($this->committee)($this->otherTenant), ($this->committee)($this->tenant)];
        $program->institutions()->attach([$foreign->id, $trashed->id]);
        $trashed->delete();

        asUser($this->coordinator)->patch(route('studyPrograms.update', $program), ($this->programPayload)($program, [$foreign->id]))->assertSessionHasNoErrors();

        expect(DB::table('institution_study_program')->where('study_program_id', $program->id)->count())->toBe(2);
    });
});

describe('institution form', function (): void {
    test('a coordinator links programmes of their padalinys but not foreign ones', function (): void {
        $committee = ($this->committee)($this->tenant);
        [$own, $foreign] = [($this->program)($this->tenant), ($this->program)($this->otherTenant)];

        asUser($this->coordinator)->patch(route('institutions.update', $committee), ($this->institutionPayload)($committee, [$own->id]))->assertSessionHasNoErrors();
        expect($committee->studyPrograms()->pluck('study_programs.id')->all())->toBe([$own->id]);

        asUser($this->coordinator)->patch(route('institutions.update', $committee), ($this->institutionPayload)($committee, [$own->id, $foreign->id]))
            ->assertSessionHasErrors('study_program_ids.1');
        // Claiming the programme's padalinys in the payload must not open it.
        asUser($this->coordinator)->patch(route('institutions.update', $committee), [
            ...($this->institutionPayload)($committee, [$foreign->id]), 'tenant_id' => $this->otherTenant->id,
        ])->assertSessionHasErrors('study_program_ids.0');
        expect($committee->studyPrograms()->count())->toBe(1);
    });

    test('someone who may not edit the institution cannot link through it', function (): void {
        $committee = ($this->committee)($this->otherTenant);

        asUser($this->coordinator)->patch(route('institutions.update', $committee), ($this->institutionPayload)($committee, [($this->program)($this->tenant)->id]))->assertForbidden();
        expect($committee->studyPrograms()->count())->toBe(0);
    });

    test('the form offers the padalinys programmes and names the committee types, subtypes included', function (): void {
        $committee = ($this->committee)($this->tenant);
        $own = ($this->program)($this->tenant);
        $foreign = ($this->program)($this->otherTenant);

        asUserWithInertia($this->coordinator)->get(route('institutions.edit', $committee))->assertInertia(fn (Assert $page) => $page
            ->where('committeeTypeIds', fn ($ids) => $ids->contains($this->committeeType->id))
            ->where('studyPrograms', fn ($programs) => $programs->pluck('id')->contains($own->id) && ! $programs->pluck('id')->contains($foreign->id))
            ->etc());
    });
});

test('merging and splitting programmes keep their committees', function (): void {
    $committee = ($this->committee)($this->tenant);
    [$source, $target, $joined, $part, $otherPart] = array_map(fn (string $name) => ($this->program)($this->tenant, $name), ['A', 'B', 'C/D', 'C', 'D']);
    $source->institutions()->attach($committee);
    $joined->institutions()->attach($committee);

    asUser($this->coordinator)->post(route('studyPrograms.merge'), [
        'target_study_program_id' => $target->id, 'source_study_program_ids' => [$source->id],
    ])->assertSessionHasNoErrors();
    SplitStudyProgram::execute($joined, [$part->id, $otherPart->id], [], null);

    foreach ([$target, $part, $otherPart] as $program) {
        expect($program->institutions()->pluck('institutions.id')->all())->toBe([$committee->id]);
    }
});

test('the index names committees and current curators, whole levels included', function (): void {
    $curatorType = DutyType::factory()->create();
    $settings = app(DutyTypeSettings::class);
    $settings->curator_type_id = $curatorType->id;
    $settings->save();
    app(SystemDutyTypes::class)->flush();

    $bachelor = ($this->program)($this->tenant, 'Fizika');
    $master = ($this->program)($this->tenant, 'Fizika', 'MA');
    $foreignMaster = ($this->program)($this->otherTenant, 'Fizika', 'MA');
    $committee = ($this->committee)($this->tenant, 'Fizikos SPK');
    $bachelor->institutions()->attach($committee);

    $duty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
    $duty->types()->attach($curatorType);
    // The factory attaches random programmes, so each term states its own.
    $term = function (array $attributes, array $programs = []) use ($duty): Dutiable {
        $term = Dutiable::factory()->create([
            'duty_id' => $duty->id, 'dutiable_id' => makeUser($this->tenant)->id, 'dutiable_type' => 'user', 'tenant_id' => null,
            'start_date' => now()->subMonth(), 'end_date' => null, 'languages' => null, ...$attributes,
        ]);
        $term->studyPrograms()->sync($programs);

        return $term;
    };
    $direct = $term([], [$bachelor->id => ['position' => 0]]);
    $wholeLevel = $term(['study_degrees' => ['MA']]);
    $term(['study_degrees' => ['MA'], 'languages' => ['en']]);
    $term(['study_degrees' => ['MA'], 'start_date' => now()->subYear(), 'end_date' => now()->subMonth()]);

    $links = ProgramCommitteePresenter::forIndex(StudyProgram::query()->get());

    expect($links[$bachelor->id])->toBe(['committees' => [['id' => $committee->id, 'name' => 'Fizikos SPK']], 'curators' => [$direct->user->name]])
        ->and($links[$master->id]['curators'])->toBe([$wholeLevel->user->name])
        ->and($links[$foreignMaster->id])->toBe(['committees' => [], 'curators' => []]);

    asUserWithInertia($this->coordinator)->get(route('studyPrograms.index'))->assertInertia(fn (Assert $page) => $page
        ->has("links.{$bachelor->id}.committees", 1)
        ->missing('studyPrograms.0.institutions')
        ->etc());
});
