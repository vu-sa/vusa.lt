<?php

namespace App\Support\StudyPrograms;

final readonly class StudyProgramComparison
{
    /**
     * @param  array<string, OfficialStudyProgram>  $official
     * @param  array<string, list<string>>  $undecided
     * @param  array<string, StudyProgramChange>  $new
     * @param  array<string, StudyProgramChange>  $changed
     * @param  array<string, StudyProgramChange>  $linked
     * @param  array<string, StudyProgramChange>  $deregistered
     * @param  list<string>  $notListed
     */
    public function __construct(
        public string $fingerprint,
        public array $official,
        public array $undecided,
        public array $new,
        public array $changed,
        public array $linked,
        public array $deregistered,
        public array $notListed,
        public int $unchangedCount,
    ) {}
}
