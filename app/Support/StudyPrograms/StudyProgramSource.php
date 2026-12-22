<?php

namespace App\Support\StudyPrograms;

use App\Enums\DegreeEnum;

final readonly class StudyProgramSource
{
    /**
     * @param  array<string, OfficialStudyProgram>  $programs
     * @param  list<string>  $unmatched  Listed programmes without exactly one state code
     */
    public function __construct(public array $programs, public ?string $latestChange = null, public array $unmatched = []) {}

    /** @return array{programs: array<string, array{stateCode: string, name: string, nameEn: ?string, degree: ?string, tenantAlias: ?string, deregisteredOn: ?string, languages: ?list<'lt'|'en'>, languageNote: ?string}>, latestChange: ?string, unmatched: list<string>} */
    public function toArray(): array
    {
        $programs = [];
        foreach ($this->programs as $code => $program) {
            $programs[$code] = array_replace(get_object_vars($program), ['degree' => $program->degree?->value]);
        }
        ksort($programs);

        return ['programs' => $programs, 'latestChange' => $this->latestChange, 'unmatched' => $this->unmatched];
    }

    /** @param array{programs: array<string, array{stateCode: string, name: string, nameEn: ?string, degree: ?string, tenantAlias: ?string, deregisteredOn: ?string, languages: ?list<'lt'|'en'>, languageNote: ?string}>, latestChange: ?string, unmatched: list<string>}|null $source */
    public static function fromArray(?array $source): ?self
    {
        if ($source === null) {
            return null;
        }

        $programs = [];
        foreach ($source['programs'] as $code => $program) {
            $program['degree'] = isset($program['degree']) ? DegreeEnum::from($program['degree']) : null;
            $programs[$code] = new OfficialStudyProgram(...$program);
        }

        return new self($programs, $source['latestChange'], $source['unmatched']);
    }
}
