<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\ActivityRequests\ResolveCheckInStarts;
use App\Actions\GetTenantsForUpserts;
use App\Enums\AgendaItemTemplate;
use App\Enums\MeetingType;
use App\Http\Controllers\Api\ApiController;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\User;
use App\Services\InstitutionActivityStatusService;
use App\Services\Institutions\InstitutionQueries;
use App\Services\InstitutionScopeResolver;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\RepStatisticsScope;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Feeds the guided action window ("Veiksmų langas") the personalised context its
 * choice screens read: which of the caller's institutions need a meeting, and
 * which of their meetings are missing something.
 *
 * Scope comes entirely from the caller's own duties and permissions, so there is
 * nothing to authorize beyond being logged in — a user can only ever see their own
 * bodies, and what they may create for.
 */
class ActionWindowApiController extends ApiController
{
    /**
     * Ranks the "papildyti posėdį" list: a meeting with no agenda items at all is
     * further from done than one whose votes are merely unfinished.
     */
    private const array COMPLETION_PRIORITY = ['no_items' => 0, 'incomplete' => 1];

    /** How far back to look when guessing when a body meets. */
    private const int PATTERN_SAMPLE = 8;

    /**
     * @route GET /api/v1/admin/action-window/context
     *
     * @routeName api.v1.admin.actionWindow.context
     */
    public function context(
        Request $request,
        InstitutionActivityStatusService $activityStatus,
        Authorizer $authorizer,
        InstitutionScopeResolver $scopes,
        ResolveCheckInStarts $checkInStarts,
    ): JsonResponse {
        $actor = $request->user();
        $institutions = InstitutionQueries::getUserInstitutionsForDashboard($actor, meetingsFrom: now()->subMonths(6));
        $starts = $checkInStarts->execute($actor, $institutions->map($this->institutionForActivityStatus(...)));

        return $this->jsonSuccess([
            'institutions' => $this->institutionPayload($institutions, $activityStatus, $starts),
            'meetingsNeedingAttention' => $this->meetingPayload($institutions),
            'institutionSearch' => $this->institutionSearchScope($actor, $authorizer, $scopes),
        ]);
    }

    /**
     * Whether the window may offer bodies beyond the caller's own duties, and which
     * tenants that search is then scoped to.
     *
     * A caller with only `.own` scope holds no `meetings.create.padalinys`, so
     * GetTenantsForUpserts hands back nothing and the option stays hidden — offering it
     * would only lead to a rejection from StoreMeetingRequest's tenant-scope rule.
     * All-scope callers get an empty list, meaning no tenant filter at all.
     *
     * The type ids let a meeting created from a calendar event narrow the search to VU SA's
     * own bodies; the index stores type ids, not the scope they currently resolve to.
     *
     * @return array{enabled: bool, tenant_ids: array<int, int>, internal_type_ids: array<int, int>, external_type_ids: array<int, int>}
     */
    private function institutionSearchScope(User $actor, Authorizer $authorizer, InstitutionScopeResolver $scopes): array
    {
        $scope = $authorizer->scope($actor, 'meetings.create.padalinys');
        $tenants = GetTenantsForUpserts::execute($actor, 'meetings.create.padalinys', $authorizer);

        return [
            'enabled' => $scope->isAllScope || $tenants->isNotEmpty(),
            'tenant_ids' => $scope->isAllScope
                ? []
                : $tenants->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
            'internal_type_ids' => $scopes->typeIdsResolvingInternal(),
            'external_type_ids' => $scopes->typeIdsResolvingExternal(),
        ];
    }

    /**
     * Translatable attributes are annotated `array|string|null` across the app, so
     * narrow to the resolved string the JSON contract promises.
     */
    private function localized(array|string|null $value): string
    {
        return is_string($value) ? $value : '';
    }

    /**
     * @param  Collection<int, Institution>  $institutions
     * @param  array<string, array{from: string|null, reason: string|null}>  $checkInStarts
     * @return array<int, array<string, mixed>>
     */
    private function institutionPayload(Collection $institutions, InstitutionActivityStatusService $activityStatus, array $checkInStarts): array
    {
        return $institutions
            ->map(function (Institution $institution) use ($activityStatus, $checkInStarts): array {
                $tracked = RepStatisticsScope::counts($institution);
                $status = $activityStatus->resolve($this->institutionForActivityStatus($institution))->toArray();
                if (! $tracked) {
                    $status['requires_action'] = false;
                    $status['priority'] = 0;
                }

                return [
                    'id' => (string) $institution->id,
                    'name' => $this->localized($institution->name),
                    'is_active' => ! $institution->isArchived(),
                    'is_archived' => $institution->isArchived(),
                    'archived_at' => $institution->archived_at?->toJSON(),
                    'is_public' => $institution->is_public,
                    'tracks_periodicity' => $tracked,
                    'tenant_shortname' => $institution->tenant?->shortname,
                    // Decides whether the window may offer to announce the meeting publicly.
                    'is_internal' => $institution->governance_scope->isInternal(),
                    'agenda_template_schemas' => AgendaItemTemplate::schemas($institution->agendaTemplates()),
                    'meeting_pattern' => $this->meetingPattern($institution),
                    'activity_status' => $status,
                    'check_in_from' => $checkInStarts[(string) $institution->id]['from'] ?? null,
                    'check_in_from_reason' => $checkInStarts[(string) $institution->id]['reason'] ?? null,
                ];
            })
            ->sortBy([
                fn (array $a, array $b) => $b['activity_status']['requires_action'] <=> $a['activity_status']['requires_action'],
                fn (array $a, array $b) => $b['tracks_periodicity'] <=> $a['tracks_periodicity'],
                fn (array $a, array $b) => $b['activity_status']['priority'] <=> $a['activity_status']['priority'],
                fn (array $a, array $b) => strcasecmp($a['name'], $b['name']),
            ])
            ->values()
            ->all();
    }

    private function institutionForActivityStatus(Institution $institution): Institution
    {
        $copy = clone $institution;
        $meetings = new EloquentCollection;

        foreach (['last_meeting_date', 'next_meeting_date'] as $attribute) {
            if ($date = $institution->getAttribute($attribute)) {
                // The date is ISO UTC; Eloquent would store its wall time unconverted.
                $meetings->push(new Meeting(['start_time' => Carbon::parse($date)->setTimezone(config('app.timezone'))]));
            }
        }

        $copy->setRelation('meetings', $meetings);

        return $copy;
    }

    /**
     * When this body usually meets, from its own history.
     *
     * A generic "tomorrow at 18:00" is wrong for almost every institution, so the window
     * only ever suggests a date it can justify: the weekday these meetings actually fall
     * on, at the time the most recent one on that weekday started.
     *
     * Email meetings are excluded — their `start_time` is a 23:59 deadline marker rather
     * than an hour anyone met at.
     *
     * @return array{weekday: int, time: string}|null
     */
    private function meetingPattern(Institution $institution): ?array
    {
        $past = $institution->meetings
            ->filter(fn (Meeting $meeting) => $meeting->type !== MeetingType::Email && $meeting->start_time->isPast())
            ->sortByDesc('start_time')
            ->take(self::PATTERN_SAMPLE);

        if ($past->isEmpty()) {
            return null;
        }

        $weekday = $past
            ->countBy(fn (Meeting $meeting) => $meeting->start_time->dayOfWeekIso)
            ->sortDesc()
            ->keys()
            ->first();

        $onThatWeekday = $past->first(
            fn (Meeting $meeting) => $meeting->start_time->dayOfWeekIso === (int) $weekday
        );

        return [
            'weekday' => (int) $weekday,
            'time' => $onThatWeekday->start_time->format('H:i'),
        ];
    }

    /**
     * Meetings the caller could still fill in, most-incomplete first. Limited to
     * meetings that have already started — there is nothing to record about one
     * that has not happened yet.
     *
     * @param  Collection<int, Institution>  $institutions
     * @return array<int, array<string, mixed>>
     */
    private function meetingPayload(Collection $institutions): array
    {
        return $institutions
            ->flatMap(fn (Institution $institution) => $institution->meetings
                ->filter(fn (Meeting $meeting) => $meeting->start_time->isPast())
                ->map(fn (Meeting $meeting) => [
                    'id' => (string) $meeting->id,
                    'title' => $meeting->title,
                    'start_time' => $meeting->start_time->toIso8601String(),
                    'institution_id' => (string) $institution->id,
                    'institution_name' => $this->localized($institution->name),
                    'completion_status' => $meeting->completion_status,
                ])
                ->all())
            ->filter(fn (array $meeting) => isset(self::COMPLETION_PRIORITY[$meeting['completion_status']]))
            ->unique('id')
            ->sortBy([
                fn (array $a, array $b) => self::COMPLETION_PRIORITY[$a['completion_status']] <=> self::COMPLETION_PRIORITY[$b['completion_status']],
                fn (array $a, array $b) => $b['start_time'] <=> $a['start_time'],
            ])
            ->take(15)
            ->values()
            ->all();
    }
}
