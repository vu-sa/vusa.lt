<?php

namespace App\Support\StudyPrograms;

use App\Enums\DegreeEnum;

final readonly class OfficialStudyProgram
{
    public const string MINOR_CODE_PATTERN = '/^[A-Z]{2}[0-9]{3}G[0-9]{2}$/D';

    /** Matches national SMPKR codes (e.g. 6121BX004) and VU minor-study codes (e.g. MX004G01). */
    public const string CODE_BODY = '(?:[0-9]{3,4}[A-Z0-9]{5,6}|[A-Z]{2}[0-9]{3}[A-Z][0-9]{2})';

    public const string CODE_PATTERN = '/^'.self::CODE_BODY.'$/D';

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
