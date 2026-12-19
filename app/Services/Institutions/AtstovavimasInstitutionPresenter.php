<?php

namespace App\Services\Institutions;

use App\Enums\InstitutionScope;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Services\InstitutionActivityStatusService;
use App\Services\RepStatisticsScope;
use Generator;
use Illuminate\Database\Eloquent\Collection;

class AtstovavimasInstitutionPresenter
{
    /**
     * @param  Collection<int, Institution>  $institutions
     * @return list<array{
     *     id: string, name: string|null, short_name: string|null, tenant: array{id: int, shortname: string}|null,
     *     types: list<array{id: int, title: string|null, slug: string|null}>, governance_scope: InstitutionScope, is_internal: bool, tracks_periodicity: bool, has_public_meetings: bool,
     *     meeting_periodicity_days: int, upcoming_meetings_count: int, incomplete_meetings_count: int|null,
     *     last_meeting_date: string|null, next_meeting_date: string|null, last_activity_at: string|null,
     *     activity_status: array{status: string, requires_action: bool, priority: int, periodicity_days: int, effective_days_since_activity: int|null, progress_percentage: int|null, last_activity_type: string|null, last_activity_at: string|null, last_meeting_at: string|null, next_meeting_at: string|null, active_check_in_until: string|null, last_completed_check_in_at: string|null}|null,
     *     active_check_in: array{id: string, institution_id: string, start_date: string, end_date: string, note: string|null}|null,
     *     check_ins: list<array{id: string, institution_id: string, start_date: string, end_date: string, note: string|null}>,
     *     membership_periods: list<array{user: array{id: string, name: string, profile_photo_path: string|null}, duty_id: string, start_date: string, end_date: string|null}>,
     *     is_secretary: bool, is_administered: bool, is_related: bool, authorized: bool, can_record: bool,
     *     relationship_direction: string|null, relationship_type: string|null, source_institution_id: string|null
     * }>
     */
    public static function rows(Collection $institutions, ?User $viewer = null): array
    {
        $activity = app(InstitutionActivityStatusService::class);
        $today = today();
        $rows = [];

        foreach ($institutions as $institution) {
            $tenant = $institution->tenant;
            $activeCheckIn = $institution->checkIns->where('end_date', '>=', $today)->where('start_date', '<=', $today)->first();
            $authorized = $institution->getAttribute('authorized') !== false;
            $tracked = RepStatisticsScope::counts($institution);
            $secretary = (bool) $institution->getAttribute('is_secretary');
            $types = [];
            foreach ($institution->types as $type) {
                $types[] = ['id' => $type->id, 'title' => $type->getTranslation('title', app()->getLocale()), 'slug' => $type->slug];
            }

            $rows[] = [
                'id' => $institution->id,
                'name' => $institution->getTranslation('name', app()->getLocale()),
                'short_name' => $institution->getTranslation('short_name', app()->getLocale()),
                'tenant' => $tenant === null ? null : ['id' => $tenant->id, 'shortname' => $tenant->shortname],
                'types' => $types,
                'governance_scope' => $institution->governance_scope,
                'is_internal' => $institution->governance_scope->isInternal(),
                'tracks_periodicity' => $tracked,
                'has_public_meetings' => $institution->has_public_meetings,
                'meeting_periodicity_days' => $institution->meeting_periodicity_days,
                'upcoming_meetings_count' => (int) $institution->getAttribute('upcoming_meetings_count'),
                'incomplete_meetings_count' => $authorized ? (int) $institution->getAttribute('incomplete_meetings_count') : null,
                'last_meeting_date' => $institution->getAttribute('last_meeting_date'),
                'next_meeting_date' => $institution->getAttribute('next_meeting_date'),
                'last_activity_at' => $institution->getAttribute('last_activity_at'),
                'activity_status' => $authorized && $tracked ? $activity->resolve($institution)->toArray() : null,
                'active_check_in' => $activeCheckIn === null ? null : self::checkIn($activeCheckIn, $authorized),
                'check_ins' => $institution->checkIns->map(fn (InstitutionCheckIn $checkIn) => self::checkIn($checkIn, $authorized))->values()->all(),
                'membership_periods' => self::membershipPeriods($institution),
                'is_secretary' => $secretary,
                'is_administered' => $secretary,
                'is_related' => (bool) $institution->getAttribute('is_related'),
                'authorized' => $authorized,
                // Untracked bodies may still record; this only answers whether the viewer may.
                'can_record' => $viewer !== null && ($viewer->can('createFor', [Meeting::class, $institution]) || $viewer->can('create', [InstitutionCheckIn::class, $institution])),
                'relationship_direction' => $institution->getAttribute('relationship_direction'),
                'relationship_type' => $institution->getAttribute('relationship_type'),
                'source_institution_id' => $institution->getAttribute('source_institution_id'),
            ];
        }

        return $rows;
    }

    /** @return array{id: string, institution_id: string, start_date: string, end_date: string, note: string|null} */
    private static function checkIn(InstitutionCheckIn $checkIn, bool $authorized): array
    {
        return [
            'id' => $checkIn->id,
            'institution_id' => $checkIn->institution_id,
            'start_date' => $checkIn->start_date->toDateString(),
            'end_date' => $checkIn->end_date->toDateString(),
            'note' => $authorized ? $checkIn->note : null,
        ];
    }

    /** @return list<array{user: array{id: string, name: string, profile_photo_path: string|null}, duty_id: string, start_date: string, end_date: string|null}> */
    public static function membershipPeriods(Institution $institution): array
    {
        $periods = [];
        foreach (self::membershipTerms($institution) as ['term' => $term, 'user' => $user]) {
            $periods[] = [
                'user' => ['id' => (string) $user->id, 'name' => $user->name, 'profile_photo_path' => $user->profile_photo_path],
                'duty_id' => $term->duty_id,
                'start_date' => $term->start_date->toDateString(),
                'end_date' => $term->end_date?->toDateString(),
            ];
        }

        return $periods;
    }

    /** @return Generator<int, array{term: Dutiable, user: User}> */
    public static function membershipTerms(Institution $institution): Generator
    {
        foreach ($institution->duties as $duty) {
            foreach ($duty->dutiables as $term) {
                if ($term->user !== null) {
                    yield ['term' => $term, 'user' => $term->user];
                }
            }
        }
    }
}
