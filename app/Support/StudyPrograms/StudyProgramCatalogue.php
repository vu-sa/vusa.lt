<?php

namespace App\Support\StudyPrograms;

use App\Models\StudyProgram;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;

final readonly class StudyProgramCatalogue
{
    /**
     * @param  Collection<array-key, StudyProgram>  $programs  Keyed by id
     * @param  Collection<array-key, Tenant>  $tenants  Keyed by alias
     */
    public function __construct(public Collection $programs, public Collection $tenants) {}
}
