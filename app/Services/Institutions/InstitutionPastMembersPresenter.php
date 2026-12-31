<?php

namespace App\Services\Institutions;

use App\Enums\StudyLanguage;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\User;
use App\Services\Duties\DutyPresenter;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Arr;

class InstitutionPastMembersPresenter
{
    /**
     * Ended terms by duty, the duty vacated last first, each with the name the duty carried then.
     *
     * @return list<array{id: string, name: string, terms: list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, duty_name: string|null, pivot: array{id: string, start_date: string, end_date: string|null, additional_photo: string|null, additional_photo_focal_point: string|null, study_programs: list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null}>, study_degrees: list<string>, study_program_note: string|null}}>}>
     */
    public static function duties(Institution $institution): array
    {
        $duties = $institution->duties()->with(['formerNames', 'users' => fn ($users) => $users
            ->whereDate('dutiables.end_date', '<', today())->orderByDesc('dutiables.end_date')->orderByDesc('dutiables.start_date')])->get();
        new EloquentCollection($duties->flatMap(fn (Duty $duty) => $duty->users->pluck('pivot'))->all())
            ->load('studyPrograms');

        $rows = [];
        foreach ($duties as $duty) {
            $terms = [];
            foreach ($duty->users as $user) {
                $terms[] = self::term($duty, $user);
            }
            if ($terms !== []) {
                $rows[] = ['id' => $duty->id, 'name' => $duty->getTranslation('name', app()->getLocale()), 'terms' => $terms];
            }
        }

        return array_values(Arr::sortDesc($rows, fn (array $row): ?string => $row['terms'][0]['pivot']['end_date']));
    }

    /** @return array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, duty_name: string|null, pivot: array{id: string, start_date: string, end_date: string|null, additional_photo: string|null, additional_photo_focal_point: string|null, study_programs: list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null}>, study_degrees: list<string>, study_program_note: string|null}} */
    private static function term(Duty $duty, User $user): array
    {
        $member = InstitutionPresenter::member($user);
        $nameThen = $duty->nameOn($user->pivot->start_date);
        $nameThen = is_array($nameThen) ? ($nameThen[app()->getLocale()] ?? $nameThen['lt'] ?? null) : $nameThen;

        return [
            ...$member,
            'duty_name' => $nameThen === $duty->getTranslation('name', app()->getLocale()) ? null : $nameThen,
            'pivot' => [
                ...$member['pivot'],
                'additional_photo' => $user->pivot->additional_photo,
                'additional_photo_focal_point' => $user->pivot->additional_photo_focal_point,
                ...DutyPresenter::studyDetails($user->pivot),
                'study_program_note' => $user->pivot->getRawOriginal('study_program_note') === null ? null : (string) $user->pivot->study_program_note,
            ],
        ];
    }
}
