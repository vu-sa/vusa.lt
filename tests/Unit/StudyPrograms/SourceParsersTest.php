<?php

use App\Enums\DegreeEnum;
use App\Support\StudyPrograms\AdmissionListText;
use App\Support\StudyPrograms\RegistryCsv;
use App\Support\StudyPrograms\StudyProgramImportException;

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
        ->and($rows['6211NX021']->languageNote)->toBe('vokiečių k. arba anglų k.')
        ->and($rows['6211NX066']->name)->toStartWith('Šiaurės ir Baltijos jūros')
        ->and($rows['6211NX066']->languages)->toBe(['en'])
        ->and($rows['6211NX024']->name)->toBe('Vertimas')
        ->and($rows['6211NX024']->languages)->toBeNull()
        ->and($rows['6211NX024']->languageNote)->toContain('meninis vertimas')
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
