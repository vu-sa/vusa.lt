<?php

use App\Enums\DegreeEnum;
use App\Support\StudyPrograms\OfficialStudyProgram;
use App\Support\StudyPrograms\StudyProgramName;
use App\Support\StudyPrograms\StudyProgramSplitter;

function splitStudyProgrammeName(string $name, ?DegreeEnum $storedDegree = null): ?array
{
    $official = [];
    $index = [];
    foreach ([
        ['6011GX001', 'Medicina', DegreeEnum::INTEGRATED_STUDIES],
        ['6121GX002', 'Slauga', DegreeEnum::BA],
        ['6211GX003', 'Slauga', DegreeEnum::MA],
        ['6211LX001', 'Tarptautinio verslo vadyba', DegreeEnum::MA],
        ['6121NX001', 'Skandinavistika', DegreeEnum::BA],
    ] as [$code, $programme, $degree]) {
        $entry = new OfficialStudyProgram($code, $programme, null, $degree, null);
        $official[$code] = $entry;
        $index[StudyProgramName::normalize($programme)][$code] = $entry;
    }

    return StudyProgramSplitter::split($name, null, $index, [
        'skandinavistika vokiečių' => ['state_code' => '6121NX001', 'specialisation' => 'vokiečių'],
        'skandinavistika norvegų' => ['state_code' => '6121NX001', 'specialisation' => 'norvegų'],
    ], $official, $storedDegree);
}

test('splits every separator and selects marked masters programmes', function (string $separator): void {
    $split = splitStudyProgrammeName("Medicina .$separator Slauga (MA) (EN)");
    expect($split['state_codes'])->toBe(['6011GX001', '6211GX003'])
        ->and($split['unrecognised'])->toBe([]);
})->with([';', '/', '|', ',']);

test('keeps slashes inside brackets and prefills an unmarked masters programme', function (): void {
    $split = splitStudyProgrammeName('Medicina / Slauga (BA/MA) / Tarptautinio verslo vadyba');
    expect($split['state_codes'])->toBe(['6011GX001', '6211LX001'])
        ->and($split['unrecognised'])->toBe(['Slauga (BA/MA)', 'Tarptautinio verslo vadyba']);
});

test('accepts a whole level and distinguishes it from a quoted masters programme', function (): void {
    expect(splitStudyProgrammeName('Magistrai ChI')['degrees'])->toBe(['MA']);
    $split = splitStudyProgrammeName('Bakalauro studijų programos, Magistro studijų programa ,,Tarptautinio verslo vadyba"');
    expect($split['state_codes'])->toBe(['6211LX001'])
        ->and($split['degrees'])->toBe(['BA'])
        ->and($split['unrecognised'])->toBe([]);
});

test('combines specialisations with one code and resolves a name without its trailing bracket', function (): void {
    $split = splitStudyProgrammeName('Skandinavistika (vokiečių) | Skandinavistika: norvegų / Medicina (grupė)');
    expect($split['state_codes'])->toBe(['6121NX001', '6011GX001'])
        ->and($split['specialisations'])->toBe(['6121NX001' => ['vokiečių', 'norvegų'], '6011GX001' => ['grupė']])
        ->and($split['unrecognised'])->toBe([]);
});

test('never proposes a programme whose degree differs from the stored degree', function (): void {
    expect(splitStudyProgrammeName('Skandinavistika', DegreeEnum::MA))->toBeNull()
        ->and(splitStudyProgrammeName('Skandinavistika', DegreeEnum::PHD))->toBeNull();

    $combined = splitStudyProgrammeName('Slauga / Tarptautinio verslo vadyba', DegreeEnum::MA);
    expect($combined['state_codes'])->toBe(['6211GX003', '6211LX001'])
        ->and($combined['unrecognised'])->toBe([]);

    $mixed = splitStudyProgrammeName('Skandinavistika / Tarptautinio verslo vadyba', DegreeEnum::MA);
    expect($mixed['state_codes'])->toBe(['6211LX001'])
        ->and($mixed['unrecognised'])->toBe(['Skandinavistika']);
});
