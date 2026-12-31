<?php

use App\Enums\DegreeEnum;
use App\Support\StudyPrograms\AdmissionDocuments;
use App\Support\StudyPrograms\AdmissionListText;
use App\Support\StudyPrograms\OfficialStudyProgram;
use App\Support\StudyPrograms\RegistryCsv;
use App\Support\StudyPrograms\StudyProgramImportException;
use App\Support\StudyPrograms\StudyProgramLanguages;
use App\Support\StudyPrograms\StudyProgramSource;

test('the registry keeps supported university programmes and their source metadata', function (): void {
    $stream = fopen(base_path('tests/Fixtures/study-programs/registry.csv'), 'rb');
    try {
        $source = RegistryCsv::parse($stream);
    } finally {
        fclose($stream);
    }

    expect($source->latestChange)->toBe('2025-05-29')
        ->and($source->programs['6121CX001']->degree)->toBe(DegreeEnum::BA)
        ->and($source->programs['6211CX003']->degree)->toBe(DegreeEnum::MA)
        ->and($source->programs['6310MX008']->degree)->toBe(DegreeEnum::PROFESSIONAL_PEDAGOGY)
        ->and($source->programs['6310MX008']->tenantAlias)->toBe('sa')
        ->and($source->programs['6211LX013']->tenantAlias)->toBe('vm')
        ->and($source->programs['601M90002']->deregisteredOn)->toBe('2017-05-15')
        ->and($source->programs)->not->toHaveKey('7330GX093')
        ->and($source->programs)->not->toHaveKey('6121PX008');
});

test('the registry accepts a quoted header after a BOM and quoted cell line breaks', function (): void {
    $stream = fopen('php://temp', 'w+b');
    fwrite($stream, "\xEF\xBB\xBF".<<<'CSV'
"prg_valst_kodas",prg_pavad_lt,prg_pavad_en,stud_pakopa_lt,prg_reg_inst_kodas,prg_isreg_data,prg_paskut_kitimas
6211CX003,"Taikomoji
chemija",Applied Chemistry,Antrosios pakopos studijos,211950810,,2025-06-01
CSV);
    rewind($stream);
    try {
        expect(RegistryCsv::parse($stream)->programs['6211CX003']->name)->toBe('Taikomoji chemija');
    } finally {
        fclose($stream);
    }
});

test('the registry rejects an unrelated CSV', function (): void {
    $stream = fopen('php://temp', 'w+b');
    fwrite($stream, "code,name\n6211CX003,Chemija");
    rewind($stream);
    try {
        expect(fn () => RegistryCsv::parse($stream))->toThrow(StudyProgramImportException::class);
    } finally {
        fclose($stream);
    }
});

test('the admission list preserves wrapped cells and recognises languages and variants', function (): void {
    $rows = AdmissionListText::parse(file_get_contents(base_path('tests/Fixtures/study-programs/admission-list.txt')))->programs;

    expect($rows['6211JX014']->languages)->toBe(['lt', 'en'])
        ->and($rows['6211NX017']->name)->toBe('Anglistika')
        ->and($rows['6211NX013']->name)->toBe('Kalbotyra')
        ->and($rows['6211NX021']->name)->toBe('Dalykinė (teisės) kalba')
        ->and($rows['6211NX021']->languages)->toBe(['en', 'other'])
        ->and($rows['6211NX021']->languageNote)->toBeNull()
        ->and($rows['6211NX066']->name)->toStartWith('Šiaurės ir Baltijos jūros')
        ->and($rows['6211NX066']->languages)->toBe(['en'])
        ->and($rows['6211NX024']->name)->toBe('Vertimas')
        ->and($rows['6211NX024']->languages)->toBe(['en', 'other'])
        ->and($rows['6211NX024']->languageNote)->toBeNull()
        ->and($rows['6211MX033']->name)->toBe('Edukologija, specializacijos: Švietimo vadyba; Vaiko teisių apsaugos vadyba')
        ->and($rows['6211MX033']->tenantAlias)->toBe('sa');
});

test('the text the browser reads from the real list keeps every programme and never guesses a blank faculty', function (): void {
    $rows = AdmissionListText::parse(file_get_contents(base_path('tests/Fixtures/study-programs/admission-list-browser.txt')))->programs;

    expect($rows)->toHaveCount(113)
        ->and($rows['6211LX078']->tenantAlias)->toBe('sa')
        ->and($rows['6211JX018']->name)->toBe('Politika ir medijos')
        ->and($rows['6211JX018']->tenantAlias)->toBeNull()
        ->and($rows['6211KX002']->tenantAlias)->toBe('tf');
});

test('the admission list refuses unknown faculties, conflicting faculties and empty inputs', function (string $text, string $message): void {
    expect(fn () => AdmissionListText::parse($text))->toThrow(StudyProgramImportException::class, $message);
})->with([
    ['NAUJAS FAKULTETAS', 'NAUJAS FAKULTETAS'],
    ["FIZIKOS FAKULTETAS\n1 6211CX003 Chemija\nFILOLOGIJOS FAKULTETAS\n1 6211CX003 Chemija", '6211CX003'],
    ['', ''],
]);

function statisticsRegistry(): StudyProgramSource
{
    $programs = [];
    foreach ([
        ['6121LX017', 'Vadyba', 'BA', null],
        ['6211LX017', 'Vadyba', 'MA', null],
        ['6121BX006', 'Programų sistemos', 'BA', null],
        ['6121BX009', 'Programų sistemos', 'BA', 'sa'],
        ['6121NX020', 'Skandinavistika', 'BA', null],
        ['6121NX024', 'Vidurio ir Rytų Europos kalbos ir kultūros', 'BA', null],
        ['6121MX044', 'Ikimokyklinio ugdymo pedagogika ir priešmokyklinis ugdymas', 'BA', 'sa'],
        ['6121MX066', 'Dalyko pedagogika', 'BA', null],
        ['6121MX068', 'Dalyko pedagogika', 'BA', null],
        ['6011KX002', 'Teisė', 'INTEGRATED_STUDIES', null],
    ] as [$code, $name, $degree, $tenant]) {
        $programs[$code] = new OfficialStudyProgram($code, $name, null, DegreeEnum::from($degree), $tenant);
    }

    return new StudyProgramSource($programs);
}

test('bachelor statistics without codes are matched through the registry', function (): void {
    $source = AdmissionDocuments::parse(file_get_contents(base_path('tests/Fixtures/study-programs/admission-statistics-browser.txt')), statisticsRegistry());
    $rows = $source->programs;

    expect($rows)->toHaveCount(7)
        ->and($rows['6121LX017']->languages)->toBe(['lt', 'en'])
        ->and($rows['6121LX017']->tenantAlias)->toBe('evaf')
        ->and($rows['6121BX006']->tenantAlias)->toBe('mif')
        ->and($rows['6121BX009']->tenantAlias)->toBe('sa')
        ->and($rows['6121NX020']->languages)->toBe(['en'])
        ->and($rows['6121NX024']->languages)->toBe(['en', 'other'])
        ->and($rows['6121NX024']->languageNote)->toBeNull()
        ->and($rows['6121MX044']->tenantAlias)->toBe('sa')
        ->and($rows['6011KX002']->languages)->toBe(['lt'])
        ->and($source->aliases['Skandinavistika (danų / norvegų / suomių / švedų k.)'])->toBe([
            'state_code' => '6121NX020', 'specialisation' => 'danų / norvegų / suomių / švedų k.',
        ])
        ->and(StudyProgramSource::fromArray($source->toArray())->aliases)->toMatchArray($source->aliases)
        ->and($source->unmatched)->toContain('Dalyko pedagogika: istorija', 'Matematikos mokymas ir edukometrija');
});

test('coded lists and statistics can be uploaded together', function (): void {
    $source = AdmissionDocuments::parse(implode(AdmissionDocuments::SEPARATOR, [
        file_get_contents(base_path('tests/Fixtures/study-programs/admission-statistics-browser.txt')),
        "FIZIKOS FAKULTETAS\n1 6211CX003 Chemija",
    ]), statisticsRegistry());

    expect($source->programs)->toHaveCount(8)->toHaveKeys(['6211CX003', '6121LX017']);
});

test('statistics without a registry and direct admission lists are refused', function (string $text, ?StudyProgramSource $registry, string $key): void {
    expect(fn () => AdmissionDocuments::parse($text, $registry))->toThrow(StudyProgramImportException::class, __('study_program_import.'.$key));
})->with([
    ["Fizikos fakultetas 173 0 20 193\nFizika 91 0 9 100", null, 'statistics_need_registry'],
    ["KONKURSINIO BALO SANDARA\nTEISĖS FAKULTETAS\n4. 6011KX002 Teisė", null, 'direct_admission_list'],
]);

test('language suffixes keep a note only when the bracket yields no language', function (string $printed, ?array $languages, ?string $note): void {
    expect(StudyProgramLanguages::read($printed))->toBe(['Programa', $languages, $note]);
})->with([
    ['Programa (vykdoma lenkų k.)', ['other'], null],
    ['Programa rusų k.', ['other'], null],
    ['Programa (vokiečių k. arba anglų k.)', ['en', 'other'], null],
    ['Programa (vykdoma k.)', null, 'vykdoma k.'],
]);

test('teaching languages are read only when every part names one', function (string $name, ?array $languages, ?string $note): void {
    expect(array_slice(StudyProgramLanguages::read($name), 1))->toBe([$languages, $note]);
})->with([
    ['Filologija (vykdoma lenkų k.)', ['other'], null],
    ['Verslas (lietuvių / anglų k.)', ['lt', 'en'], null],
    ['Verslas (anglų k., Vilniuje)', null, 'anglų k., Vilniuje'],
    ['Verslas (anglų k., kita: prancūzų ir vokiečių kalbomis)', null, 'anglų k., kita: prancūzų ir vokiečių kalbomis'],
]);

test('registry and admission list recognise minor-study codes such as MX004G01 as MINOR_STUDIES', function (): void {
    $stream = fopen('php://temp', 'w+b');
    fwrite($stream, <<<'CSV'
prg_valst_kodas,prg_pavad_lt,prg_pavad_en,stud_pakopa_lt,prg_reg_inst_kodas,prg_isreg_data,prg_paskut_kitimas
MX004G01,Dalyko pedagogika,Subject Pedagogy,Pirmosios pakopos studijos,211950810,,2026-01-10
CSV);
    rewind($stream);
    try {
        $registry = RegistryCsv::parse($stream);
    } finally {
        fclose($stream);
    }

    $admission = AdmissionListText::parse("FILOSOFIJOS FAKULTETAS\n1 MX004G01 Dalyko pedagogika");

    expect($registry->programs)->toHaveKey('MX004G01')
        ->and($registry->programs['MX004G01']->degree)->toBe(DegreeEnum::MINOR_STUDIES)
        ->and($admission->programs)->toHaveKey('MX004G01')
        ->and($admission->programs['MX004G01']->degree)->toBe(DegreeEnum::MINOR_STUDIES)
        ->and($admission->programs['MX004G01']->tenantAlias)->toBe('fsf');
});
