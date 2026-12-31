<?php

namespace App\Services\StudyPrograms;

use App\Actions\Duties\ResolveTermCadences;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;

final class StudyProgramUsagePresenter
{
    /**
     * Every term that keeps the programme from being deleted, current ones first. Terms on duties
     * the viewer may not open are only counted.
     *
     * @return array{terms: list<array{id: string, start_date: string, end_date: string|null, study_program_note: string|null, person: array{id: string|null, name: string, pronouns: string|null, profile_photo_path: string|null, profile_photo_focal_point: string|null}, duty: array{id: string|null, name: string, institution: string|null}, use_original_duty_name: bool, cadences: list<array{id: string}>}>, cadences: list<array{id: string, label: string, start_date: string, end_date: string}>, hidden_count: int}
     */
    public static function forEdit(StudyProgram $program, User $viewer): array
    {
        $withTrashed = fn (Relation $query) => $query->withoutGlobalScope(SoftDeletingScope::class);
        $rows = $program->dutiables()
            ->with(['user' => $withTrashed, 'duty' => $withTrashed, 'duty.institution' => $withTrashed])
            ->orderByRaw('dutiables.end_date is null desc')
            ->orderByDesc('dutiables.end_date')->orderByDesc('dutiables.start_date')->orderBy('dutiables.id')
            ->get();

        $visible = [];
        $shown = $rows->filter(function (Dutiable $row) use (&$visible, $viewer): bool {
            return $row->duty !== null && ($visible[$row->duty_id] ??= $viewer->can('view', $row->duty));
        })->values();
        $history = ResolveTermCadences::execute($shown->pluck('duty'), $shown);

        return [
            'terms' => $shown->map(fn (Dutiable $row): array => self::term($row, $history['terms'][$row->id] ?? []))->all(),
            'cadences' => $history['cadences'],
            'hidden_count' => $rows->count() - $shown->count(),
        ];
    }

    /**
     * @param  list<array{id: string}>  $cadences
     * @return array{id: string, start_date: string, end_date: string|null, study_program_note: string|null, person: array{id: string|null, name: string, pronouns: string|null, profile_photo_path: string|null, profile_photo_focal_point: string|null}, duty: array{id: string|null, name: string, institution: string|null}, use_original_duty_name: bool, cadences: list<array{id: string}>}
     */
    private static function term(Dutiable $row, array $cadences): array
    {
        $user = $row->user;
        $duty = $row->duty;

        return [
            'id' => $row->id,
            'start_date' => $row->start_date->toDateString(),
            'end_date' => $row->end_date?->toDateString(),
            'study_program_note' => $row->getRawOriginal('study_program_note') === null ? null : (string) $row->study_program_note,
            'person' => [
                'id' => $user === null || $user->trashed() ? null : $user->id,
                'name' => $user->name ?? '',
                'pronouns' => $user?->pronouns,
                'profile_photo_path' => $user?->profile_photo_path,
                'profile_photo_focal_point' => $user?->profile_photo_focal_point,
            ],
            'duty' => [
                'id' => $duty === null || $duty->trashed() ? null : $duty->id,
                'name' => (string) $duty?->name,
                'institution' => $duty?->institution?->name,
            ],
            'use_original_duty_name' => (bool) $row->use_original_duty_name,
            'cadences' => $cadences,
        ];
    }
}
