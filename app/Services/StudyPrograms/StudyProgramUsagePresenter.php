<?php

namespace App\Services\StudyPrograms;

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
     * @return array{terms: list<array{id: string, start_date: string, end_date: string|null, person: array{id: string|null, name: string, pronouns: string|null}, duty: array{id: string|null, name: string, institution: string|null}, use_original_duty_name: bool}>, hidden_count: int}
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
        $terms = [];
        foreach ($rows as $row) {
            $duty = $row->duty;
            if ($duty === null || ! ($visible[$duty->id] ??= $viewer->can('view', $duty))) {
                continue;
            }
            $terms[] = self::term($row);
        }

        return ['terms' => $terms, 'hidden_count' => $rows->count() - count($terms)];
    }

    /** @return array{id: string, start_date: string, end_date: string|null, person: array{id: string|null, name: string, pronouns: string|null}, duty: array{id: string|null, name: string, institution: string|null}, use_original_duty_name: bool} */
    private static function term(Dutiable $row): array
    {
        $user = $row->user;
        $duty = $row->duty;

        return [
            'id' => $row->id,
            'start_date' => $row->start_date->toDateString(),
            'end_date' => $row->end_date?->toDateString(),
            'person' => [
                'id' => $user === null || $user->trashed() ? null : $user->id,
                'name' => $user->name ?? '',
                'pronouns' => $user?->pronouns,
            ],
            'duty' => [
                'id' => $duty === null || $duty->trashed() ? null : $duty->id,
                'name' => (string) $duty?->name,
                'institution' => $duty?->institution?->name,
            ],
            'use_original_duty_name' => (bool) $row->use_original_duty_name,
        ];
    }
}
