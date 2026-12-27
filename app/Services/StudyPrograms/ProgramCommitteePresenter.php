<?php

namespace App\Services\StudyPrograms;

use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\Services\SystemDutyTypes;
use Illuminate\Database\Eloquent\Collection;

/** Study programmes, the committees linked to them and the people who curate them. */
final class ProgramCommitteePresenter
{
    /**
     * Keyed by programme id.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @return array<string, array{committees: list<array{id: string, name: string}>, curators: list<string>}>
     */
    public static function forIndex(Collection $programs): array
    {
        // Own copies, so the page's rows do not start carrying their committees.
        $programs = StudyProgram::withTrashed()->whereKey($programs->modelKeys())->with('institutions:id,name')->get();
        $terms = self::curatorTerms();

        $rows = [];
        foreach ($programs as $program) {
            $curators = [];
            foreach ($terms as $term) {
                if (self::curates($term, $program)) {
                    $curators[$term->user->id] = (string) $term->user->name;
                }
            }

            $rows[$program->id] = ['committees' => self::committees($program), 'curators' => array_values($curators)];
        }

        return $rows;
    }

    /** @return list<array{id: string, name: string}> */
    public static function committees(StudyProgram $program): array
    {
        $rows = [];
        foreach ($program->institutions as $institution) {
            $rows[] = ['id' => $institution->id, 'name' => (string) $institution->name];
        }

        return $rows;
    }

    /**
     * Programmes the institution form offers: its own padalinys and those where the user edits programmes,
     * plus whatever is linked already.
     *
     * @return list<array{id: string, name: string, degree: string, tenant_id: int, tenant: string}>
     */
    public static function programOptions(User $user, ?Institution $institution = null): array
    {
        $tenantIds = app(ModelAuthorizer::class)->tenants($user, 'studyPrograms.update.padalinys')->modelKeys();
        // On create the padalinys is not chosen yet, so every one the user may choose counts.
        $ownIds = $institution === null
            ? app(ModelAuthorizer::class)->tenants($user, 'institutions.create.padalinys')->modelKeys()
            : [$institution->tenant_id];

        $programs = StudyProgram::query()->with('tenant:id,shortname')
            ->where(fn ($query) => $query->whereNull('archived_at')->whereIn('tenant_id', [...$ownIds, ...$tenantIds]))
            ->when($institution, fn ($query) => $query->orWhereIn('id', $institution->studyPrograms()->select('study_programs.id')))
            ->get()->sortBy(fn (StudyProgram $program): string => mb_strtolower((string) $program->name));

        $rows = [];
        foreach ($programs as $program) {
            $rows[] = [
                'id' => $program->id,
                'name' => (string) $program->name,
                'degree' => $program->degree,
                'tenant_id' => (int) $program->tenant_id,
                'tenant' => $program->tenant->shortname,
            ];
        }

        return $rows;
    }

    /** @return list<array{id: string, name: string, degree: string, can_update: bool}> */
    public static function forInstitution(Institution $institution, User $user): array
    {
        $rows = [];
        foreach ($institution->studyPrograms->sortBy(fn (StudyProgram $program): string => mb_strtolower((string) $program->name)) as $program) {
            $rows[] = [
                'id' => $program->id,
                'name' => (string) $program->name,
                'degree' => $program->degree,
                'can_update' => $user->can('update', $program),
            ];
        }

        return $rows;
    }

    /** @return Collection<int, Dutiable> */
    private static function curatorTerms(): Collection
    {
        return Dutiable::query()->activeOn()->has('user')
            ->whereHas('duty', fn ($duty) => $duty->whereHas('types', fn ($types) => $types->whereIn('duty_types.id', app(SystemDutyTypes::class)->curatorIds())))
            ->with(['user:id,name', 'studyPrograms:id', 'duty:id,institution_id', 'duty.institution:id,tenant_id'])
            ->get();
    }

    /** Named directly, or through a whole level in the programme's padalinys taught in the term's language. */
    private static function curates(Dutiable $term, StudyProgram $program): bool
    {
        if ($term->studyPrograms->contains($program->id)) {
            return true;
        }

        $languages = $program->languages?->pluck('value')->all() ?? [];
        $termLanguages = $term->languages?->pluck('value')->all() ?? [];

        return in_array($program->degree, $term->studyDegreeValues(), true)
            && (int) ($term->tenant_id ?? $term->duty?->institution?->tenant_id) === (int) $program->tenant_id
            && ($languages === [] || $termLanguages === [] || array_intersect($languages, $termLanguages) !== []);
    }
}
