<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ContactPresentationService;
use Illuminate\Database\Eloquent\Collection;

describe('ContactPresentationService', function (): void {
    beforeEach(function (): void {
        $this->service = new ContactPresentationService;
    });

    describe('getGroupKey', function (): void {
        test('returns study program name for study_program grouping', function (): void {
            $studyProgram = new StudyProgram;
            $studyProgram->name = ['lt' => 'Informatika', 'en' => 'Computer Science'];

            $dutiable = new Dutiable;
            $dutiable->setRelation('studyPrograms', new Collection([$studyProgram]));

            expect($this->service->getGroupKey($dutiable, 'study_program'))->toBe('Informatika');
        });

        test('returns translated fallback when study program is missing', function (): void {
            $dutiable = new Dutiable;
            $dutiable->setRelation('studyPrograms', new Collection);

            expect($this->service->getGroupKey($dutiable, 'study_program'))->toBe('Kita');
        });

        test('returns dutiable tenant shortname for tenant grouping', function (): void {
            $dutiable = new Dutiable;
            $dutiable->setRelation('tenant', new Tenant(['shortname' => 'VU MIF']));

            expect($this->service->getGroupKey($dutiable, 'tenant'))->toBe('VU MIF');
        });

        test('returns duty institution tenant shortname when dutiable tenant is null', function (): void {
            $institution = new Institution;
            $institution->setRelation('tenant', new Tenant(['shortname' => 'VU SA']));

            $duty = new Duty;
            $duty->setRelation('institution', $institution);

            $dutiable = new Dutiable;
            $dutiable->setRelation('tenant', null);

            expect($this->service->getGroupKey($dutiable, 'tenant', $duty))->toBe('VU SA');
        });

        test('returns translated fallback when no tenant can be resolved', function (): void {
            $dutiable = new Dutiable;
            $dutiable->setRelation('tenant', null);

            expect($this->service->getGroupKey($dutiable, 'tenant'))->toBe('Kita');
        });

        test('returns translated fallback for unknown grouping type', function (): void {
            $dutiable = new Dutiable;

            expect($this->service->getGroupKey($dutiable, 'unknown'))->toBe('Kita');
        });
    });

    describe('sortHolders', function (): void {
        beforeEach(function (): void {
            $institution = new Institution;
            $institution->setRelation('tenant', new Tenant(['shortname' => 'VU SA']));

            $this->duty = new Duty;
            $this->duty->setRelation('institution', $institution);

            $this->holder = function (string $name, ?string $tenant = null, ?string $program = null): User {
                $dutiable = new Dutiable;
                $dutiable->setRelation('tenant', $tenant === null ? null : new Tenant(['shortname' => $tenant]));

                if ($program === null) {
                    $dutiable->setRelation('studyPrograms', new Collection);
                } else {
                    $studyProgram = new StudyProgram;
                    $studyProgram->name = ['lt' => $program, 'en' => $program];
                    $dutiable->setRelation('studyPrograms', new Collection([$studyProgram]));
                }

                return new User(['name' => $name])->setRelation('pivot', $dutiable);
            };
        });

        test('sorts an ungrouped duty by name', function (): void {
            $this->duty->contacts_grouping = 'none';
            $holders = collect([($this->holder)('Žydrūnas'), ($this->holder)('Agnė'), ($this->holder)('Jonas')]);

            expect($this->service->sortHolders($this->duty, $holders)->pluck('name')->all())
                ->toBe(['Agnė', 'Jonas', 'Žydrūnas']);
        });

        test('groups by padalinys, using the duty padalinys for an ordinary seat, then by name', function (): void {
            $this->duty->contacts_grouping = 'tenant';
            $holders = collect([($this->holder)('Andrius'), ($this->holder)('Rasa', 'FSF'), ($this->holder)('Jonas', 'FSF')]);

            expect($this->service->sortHolders($this->duty, $holders)->pluck('name')->all())
                ->toBe(['Jonas', 'Rasa', 'Andrius']);
        });

        test('groups by study programme with members without one last', function (): void {
            $this->duty->contacts_grouping = 'study_program';
            $holders = collect([
                ($this->holder)('Aistė'),
                ($this->holder)('Tomas', program: 'Matematika'),
                ($this->holder)('Ugnė', program: 'Informatika'),
            ]);

            expect($this->service->sortHolders($this->duty, $holders)->pluck('name')->all())
                ->toBe(['Ugnė', 'Tomas', 'Aistė']);
        });
    });
});

test('curator sections keep term-specific languages and accept exactly half assigned', function (): void {
    $term = fn (array $programmes, array $degrees, array $languages): array => [
        'study_programs' => $programmes, 'study_degrees' => $degrees, 'languages' => $languages,
    ];
    $program = fn (string $id, string $name, string $degree = 'BA'): array => compact('id', 'name', 'degree');
    $people = [
        'one' => [
            $term([$program('two', 'Žinios 2'), $program('ten', 'Žinios 10'), $program('m', 'Magistras', 'MA')], ['BA', 'MA'], ['en']),
            $term([$program('two', 'Žinios 2'), $program('c', 'Čia'), $program('i', 'Teisė', 'INTEGRATED_STUDIES')], ['BA', 'INTEGRATED_STUDIES'], ['lt']),
            $term([], [], ['lt']),
        ],
        'two' => [$term([], [], ['en'])],
    ];

    $sections = ContactPresentationService::curatorSections($people, 'lt');
    expect(array_column($sections, 'key'))->toBe([
        'level:BA', 'program:c', 'program:two', 'program:ten', 'level:INTEGRATED_STUDIES',
        'program:i', 'level:MA', 'program:m', 'other',
    ])
        ->and($sections[2]['people'])->toBe([['contact_id' => 'one', 'languages' => ['lt', 'en']]])
        ->and($sections[7]['people'])->toBe([['contact_id' => 'one', 'languages' => ['en']]])
        ->and($sections[8]['people'])->toBe([['contact_id' => 'two', 'languages' => ['en']]])
        ->and(ContactPresentationService::curatorSections($people + ['three' => [$term([], [], ['lt'])]], 'lt'))->toBeNull();
});

test('a curator with a second, unassigned term stays findable in that language', function (): void {
    $sections = ContactPresentationService::curatorSections(['one' => [
        ['study_programs' => [['id' => 'p', 'name' => 'Biologija', 'degree' => 'BA']], 'study_degrees' => [], 'languages' => ['lt']],
        ['study_programs' => [], 'study_degrees' => [], 'languages' => ['en']],
    ]], 'lt');

    expect(array_column($sections, 'key'))->toBe(['program:p', 'other'])
        ->and($sections[1]['people'])->toBe([['contact_id' => 'one', 'languages' => ['en']]]);
});

test('curator sections keep term-specific notes per section for concurrent terms', function (): void {
    $sections = ContactPresentationService::curatorSections(['one' => [
        [
            'study_programs' => [['id' => 'ps', 'name' => 'Programų sistemos', 'degree' => 'BA']],
            'study_degrees' => [],
            'languages' => ['lt'],
            'study_program_note' => '1 grupė',
        ],
        [
            'study_programs' => [['id' => 'inf', 'name' => 'Informatika', 'degree' => 'BA']],
            'study_degrees' => [],
            'languages' => ['lt'],
            'study_program_note' => '3 grupė',
        ],
    ]], 'lt');

    $byKey = collect($sections)->keyBy('key');
    expect($byKey['program:ps']['people'][0]['note'])->toBe('1 grupė')
        ->and($byKey['program:inf']['people'][0]['note'])->toBe('3 grupė');
});
