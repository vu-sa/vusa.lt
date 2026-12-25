<?php

namespace App\Support\StudyPrograms;

use App\Enums\DegreeEnum;

final readonly class OfficialStudyProgram
{
    public const string CODE_PATTERN = '/^[0-9]{3,4}[A-Z0-9]{5,6}$/D';

    /** @param list<string>|null $languages */
    public function __construct(
        public string $stateCode,
        public string $name,
        public ?string $nameEn,
        public ?DegreeEnum $degree,
        public ?string $tenantAlias,
        public ?string $deregisteredOn = null,
        public ?array $languages = null,
        public ?string $languageNote = null,
    ) {}
}
