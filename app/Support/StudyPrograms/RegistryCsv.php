<?php

namespace App\Support\StudyPrograms;

use App\Enums\DegreeEnum;

final class RegistryCsv
{
    private const array INSTITUTIONS = ['211950810' => null, '111951345' => 'sa', '111966429' => 'vm'];

    private const array HEADERS = [
        'prg_valst_kodas', 'prg_pavad_lt', 'prg_pavad_en', 'stud_pakopa_lt',
        'prg_reg_inst_kodas', 'prg_isreg_data', 'prg_paskut_kitimas',
    ];

    /** @param resource $stream */
    public static function parse($stream): StudyProgramSource
    {
        if (fread($stream, 3) !== "\xEF\xBB\xBF") {
            rewind($stream);
        }
        $header = fgetcsv($stream, escape: '');
        $columns = array_flip($header ?: []);
        if (array_diff(self::HEADERS, array_keys($columns)) !== []) {
            throw new StudyProgramImportException(__('study_program_import.registry_headers'));
        }

        $programs = [];
        $latest = null;
        while (($row = fgetcsv($stream, escape: '')) !== false) {
            $read = static fn (string $column): string => trim($row[$columns[$column]] ?? '');
            $institution = $read('prg_reg_inst_kodas');
            if (! array_key_exists($institution, self::INSTITUTIONS)) {
                continue;
            }

            $change = $read('prg_paskut_kitimas');
            if ($change !== '' && ($latest === null || $change > $latest)) {
                $latest = $change;
            }

            $code = $read('prg_valst_kodas');
            $degree = self::degree($read('stud_pakopa_lt'), $code);
            $name = preg_replace('/\s+/u', ' ', $read('prg_pavad_lt'));
            if ($degree === null || ! preg_match(OfficialStudyProgram::CODE_PATTERN, $code) || ! $name) {
                continue;
            }

            $programs[$code] = new OfficialStudyProgram(
                $code, $name, preg_replace('/\s+/u', ' ', $read('prg_pavad_en')) ?: null, $degree,
                self::INSTITUTIONS[$institution], $read('prg_isreg_data') ?: null,
            );
        }

        if ($programs === []) {
            throw new StudyProgramImportException(__('study_program_import.registry_empty'));
        }

        return new StudyProgramSource($programs, $latest);
    }

    private static function degree(string $cycle, string $code = ''): ?DegreeEnum
    {
        return match (true) {
            preg_match(OfficialStudyProgram::MINOR_CODE_PATTERN, $code) === 1 || mb_stripos($cycle, 'gretutin') !== false => DegreeEnum::MINOR_STUDIES,
            str_contains($cycle, '(pedagogikos)') => DegreeEnum::PROFESSIONAL_PEDAGOGY,
            str_starts_with($cycle, 'Pirmosios') => DegreeEnum::BA,
            str_starts_with($cycle, 'Antrosios') => DegreeEnum::MA,
            str_starts_with($cycle, 'Vientisosios') => DegreeEnum::INTEGRATED_STUDIES,
            default => null,
        };
    }
}
