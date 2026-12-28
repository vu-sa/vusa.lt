<?php

namespace App\Services\Institutions;

use App\Models\Cadence;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class InstitutionSecretaryPresenter
{
    /**
     * The roster of every term that applies to this institution, for the edit form.
     *
     * The institution's own overrides when
     * it has any, otherwise the global ladder it inherits.
     *
     * @return list<array{cadence_id: string, label: string, start_date: string, end_date: string, is_global: bool, is_current: bool, is_past: bool, secretaries: list<array{id: string, name: string, email: string|null, profile_photo_path: string|null}>}>
     */
    public static function rosters(Institution $institution): array
    {
        $cadences = $institution->cadences()->exists()
            ? Cadence::query()->forInstitution($institution->id)->get()
            : Cadence::query()->globalLadder()->get();

        $assignments = $institution->secretaryAssignments()
            ->with('user:id,name,email,profile_photo_path')
            ->get()
            ->groupBy('cadence_id');

        $today = Carbon::today();

        return $cadences
            ->sortByDesc('start_date')
            ->values()
            ->map(function (Cadence $cadence) use ($assignments, $today) {
                $secretaryList = $assignments->get($cadence->id, collect())
                    ->map(fn (InstitutionSecretary $assignment) => self::user($assignment->user))
                    ->filter()
                    ->values()
                    ->all();

                return [
                    'cadence_id' => $cadence->id,
                    'label' => $cadence->label,
                    'start_date' => $cadence->start_date->toDateString(),
                    'end_date' => $cadence->end_date->toDateString(),
                    'is_global' => $cadence->institution_id === null,
                    'is_current' => $cadence->contains($today),
                    'is_past' => $cadence->end_date->lt($today),
                    'secretaries' => $secretaryList,
                ];
            })
            ->all();
    }

    /**
     * Users in the shape the avatar groups want.
     *
     * @param  Collection<int, User>  $users
     * @return list<array{id: string, name: string, email: string|null, profile_photo_path: string|null}>
     */
    public static function users(Collection $users): array
    {
        return $users->map(fn (User $user) => self::user($user))->filter()->values()->all();
    }

    /**
     * @return array{id: string, name: string, email: string|null, profile_photo_path: string|null}|null
     */
    private static function user(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'profile_photo_path' => $user->profile_photo_path,
        ];
    }
}
