<?php

namespace App\Services\StudyPrograms;

use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Support\StudyPrograms\StudyProgramCatalogue;

final class StudyProgramQueries
{
    public static function load(bool $lock = false): StudyProgramCatalogue
    {
        $programs = StudyProgram::withTrashed()->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get()->keyBy('id');
        $programs->loadCount([
            'dutiables as terms_count',
            'dutiables as current_terms_count' => fn ($query) => $query
                ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', today())),
        ]);

        return new StudyProgramCatalogue($programs, Tenant::query()->get(['id', 'alias', 'shortname', 'type'])->keyBy('alias'));
    }
}
