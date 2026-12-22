<?php

namespace App\Support\StudyPrograms;

final readonly class StudyProgramChange
{
    /**
     * @param  list<string>  $programIds  Kept programme first
     * @param  list<array{field: 'state_code'|'name_lt'|'name_en'|'degree'|'tenant'|'languages'|'offered', from: ?string, to: ?string}>  $changes
     */
    public function __construct(
        public string $key,
        public OfficialStudyProgram $official,
        public array $programIds = [],
        public array $changes = [],
        public bool $restores = false,
    ) {}
}
