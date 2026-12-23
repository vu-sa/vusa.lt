<?php

namespace App\Http\Requests\Concerns;

use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

/** Needs ValidatesTenantScope on the same request. */
trait ValidatesProgramCommitteeLinks
{
    /**
     * A new link stays in the record's own padalinys or in one where the user may edit the other side.
     * Links that already exist always pass, so saving never fails over a link somebody else made.
     *
     * @param  Builder<covariant \App\Models\Institution|StudyProgram>  $candidates
     * @param  list<string>  $linkedIds
     */
    protected function linkableIds(string $field, Builder $candidates, array $linkedIds, ?int $tenantId, string $permission): In
    {
        $requested = array_filter((array) $this->input($field), is_string(...));
        $tenantIds = array_filter([$tenantId, ...$this->authorizedTenantIds($permission)]);

        return Rule::in([...$linkedIds, ...$candidates->whereKey($requested)->whereIn('tenant_id', $tenantIds)->pluck('id')->all()]);
    }
}
