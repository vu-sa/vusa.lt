<?php

namespace App\Support\StudyPrograms;

final class AdmissionDocuments
{
    /** Between the texts of two uploaded PDFs. */
    public const string SEPARATOR = "\f";

    /** VU's admission lists carry state codes; its bachelor's statistics do not and are matched through the registry. */
    public static function parse(string $text, ?StudyProgramSource $registry): StudyProgramSource
    {
        $coded = [];
        $statistics = [];
        foreach (explode(self::SEPARATOR, $text) as $document) {
            // Its score formulas share lines with the names, and it lists only applicants who already hold a degree.
            if (str_contains($document, 'KONKURSINIO BALO SANDARA')) {
                throw new StudyProgramImportException(__('study_program_import.direct_admission_list'));
            }

            if (preg_match('/^(?:\d+\.?\s+)?[0-9]{3,4}[A-Z][A-Z0-9]{4,5}\b/m', $document)) {
                $coded[] = $document;
            } else {
                $statistics[] = $document;
            }
        }

        $programs = $coded === [] ? [] : AdmissionListText::parse(implode("\n".AdmissionListText::EMPTY_ROW."\n", $coded))->programs;
        $unmatched = [];
        $aliases = [];
        foreach ($statistics as $document) {
            $source = AdmissionStatisticsText::parse($document, $registry);
            $programs += $source->programs;
            $aliases += $source->aliases;
            $unmatched = [...$unmatched, ...$source->unmatched];
        }

        return new StudyProgramSource($programs, unmatched: $unmatched, aliases: $aliases);
    }
}
