<?php

namespace App\Actions\Institutions;

use App\Actions\Cadences\ResolveCadenceWindows;
use App\Actions\Dutiables\ReconcileExOfficioSeats;
use App\Actions\ForgetUserAccess;
use App\Actions\ProjectDutyResponsibilities;
use App\Actions\ResyncTaskAssigneesForCadence;
use App\Enums\MailingListSourceType;
use App\Http\Middleware\HandleInertiaRequests;
use App\Jobs\CleanMergedInstitutionMedia;
use App\Listeners\QueueMailingListSync;
use App\Models\AgendaItemHandoff;
use App\Models\CadenceStart;
use App\Models\Document;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\MailingListSource;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\ResponsibilityGrant;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ContentResolution\ContentPartResolver;
use App\Services\Duties\DutyAssignmentService;
use App\Services\InstitutionRelationService;
use App\Services\Meetings\GanttTimelineBounds;
use App\Services\ModelAuthorizer;
use App\Services\PublicUrlService;
use App\Services\RepStatisticsCache;
use App\Services\ResponsibilityResolver;
use App\Services\SeasonRewards;
use App\Support\MergeRepointer;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use App\Tasks\Handlers\PeriodicityGapTaskHandler;
use App\Tasks\Subscribers\MeetingTaskSubscriber;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class MergeInstitutions
{
    public const array REPOINT = [
        ['duties', 'institution_id'],
        ['documents', 'institution_id'],
        ['institution_activity_requests', 'institution_id'],
        ['institution_check_ins', 'institution_id'],
        ['tenants', 'primary_institution_id'],
    ];

    public const array PIVOTS = [
        'institution_follows' => ['user_id'],
        'institution_meeting' => ['meeting_id'],
        'institution_problem' => ['problem_id'],
        'institution_secretaries' => ['cadence_id', 'user_id'],
        'institution_study_program' => ['study_program_id'],
    ];

    private const array MORPHS = [
        'activity_log' => ['subject', 'root_subject'],
        'comments' => ['commentable'],
        'fileable_files' => ['fileable'],
        'public_urls' => ['urlable'],
        'tasks' => ['taskable'],
    ];

    /** @param list<string> $sourceIds */
    public static function execute(string $targetId, array $sourceIds, User $actor): Institution
    {
        Gate::forUser($actor)->authorize('merge', Institution::class);
        $ids = [$targetId, ...$sourceIds];
        if ($sourceIds === [] || count(array_unique($ids)) !== count($ids)) {
            self::reject('invalid');
        }

        return DB::transaction(function () use ($ids, $targetId, $sourceIds, $actor): Institution {
            $duties = Duty::withTrashed()->whereIn('institution_id', $ids)->get();
            app(DutyAssignmentService::class)->lockDuties($duties, $ids);
            $records = Institution::query()->with('tenant')->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $target = $records->get($targetId);
            if ($target === null || $records->count() !== count($ids)) {
                self::reject('invalid');
            }

            $sources = $records->except([$targetId]);
            if ($target->isArchived()) {
                self::reject('archived');
            }
            Gate::forUser($actor)->authorize('update', $target);
            abort_unless($sources->every(fn (Institution $source): bool => self::mayMergeSource($actor, $source)), 403);
            if ($records->pluck('tenant_id')->filter()->unique()->count() > 1) {
                self::reject('tenant');
            }

            $dutyIds = Duty::withTrashed()->whereIn('institution_id', $ids)->orderBy('id')->lockForUpdate()->pluck('id')->all();
            $scopedDutyIds = ResponsibilityGrant::dutyIdsQuery(ResponsibilityGrant::query()
                ->where('scope_type', MorphMap::alias(Institution::class))->whereIn('scope_id', $sourceIds))
                ->pluck('duty_id');
            $holders = Dutiable::query()->whereIn('duty_id', $scopedDutyIds->merge($dutyIds)->unique())
                ->where('dutiable_type', MorphMap::alias(User::class))->pluck('dutiable_id');
            $secretaries = DB::table('institution_secretaries')->whereIn('institution_id', $ids)->pluck('user_id');
            $primaryTenants = Tenant::query()->whereIn('primary_institution_id', $sourceIds)->orderBy('id')->lockForUpdate()->get();
            $checkIns = InstitutionCheckIn::query()->whereIn('institution_id', $sourceIds)->get(['id', 'tenant_id']);
            $seasonTenantIds = $records->pluck('tenant_id')->merge($checkIns->pluck('tenant_id'))->filter()->unique();
            $changedTenantSources = $sources->filter(fn (Institution $source): bool => $source->tenant_id !== $target->tenant_id)->modelKeys();
            $changedTenantDuties = $duties->whereIn('institution_id', $changedTenantSources)->modelKeys();
            $affected = [
                'meetings' => DB::table('institution_meeting')->whereIn('institution_id', $ids)->pluck('meeting_id')->unique(),
                'documents' => DB::table('documents')->whereIn('institution_id', $sourceIds)->pluck('id'),
                'checkIns' => $checkIns->modelKeys(),
            ];

            self::moveCadences($targetId, $ids);
            self::moveLinks($targetId, $ids);
            self::moveHandoffs($targetId, $ids);
            self::moveSuccessions($targetId, $ids);
            self::deduplicateGapTasks($target, $ids);

            foreach ($sources as $source) {
                self::moveReferences($target, $source, $ids);
                if ($source->forceDeleteBlockedReason() !== null) {
                    self::reject('invalid');
                }

                $mediaIds = $source->media()->pluck('id')->all();
                if ($mediaIds !== []) {
                    CleanMergedInstitutionMedia::dispatch($source->id, $mediaIds)->afterCommit();
                }
                $source->forceDeleteQuietly();
            }

            app(ResponsibilityResolver::class)->flush();
            ProjectDutyResponsibilities::forDuties($scopedDutyIds->merge($dutyIds));
            if ($changedTenantDuties !== []) {
                app(DutyAssignmentService::class)->batchMembershipAudits(fn () => Dutiable::query()
                    ->whereIn('duty_id', $changedTenantDuties)->whereNull('via_dutiable_id')->notEnded()
                    ->whereHas('duty.exOfficioTargetDuties')
                    ->eachById(fn (Dutiable $term) => ReconcileExOfficioSeats::forSource($term)));
            }
            app(PeriodicityGapTaskHandler::class)->reconcileAfterMeetingChange($target, $actor);
            ResyncTaskAssigneesForCadence::institutionWindowsChanged(
                Institution::query()->whereKey($targetId)->orWhere('cadence_institution_id', $targetId)->pluck('id'),
            );
            ForgetUserAccess::execute($holders->merge($secretaries));
            InstitutionRelationService::flush();
            $taskSubscriber = app(MeetingTaskSubscriber::class);
            Meeting::query()->whereKey($affected['meetings']->values()->all())
                ->where(fn ($query) => $query->where('start_time', '>=', today()->subDays(90))
                    ->orWhereHas('tasks', fn ($tasks) => $tasks->whereIn('action_type', Task::AGENDA_ACTION_TYPES)->whereNull('completed_at')))
                ->eachById(fn (Meeting $meeting) => $taskSubscriber->refreshAgendaProgress($meeting, refreshSchedule: true, notifyAudience: false));

            activity()->performedOn($target)->causedBy($actor)->event('institutions_merged')
                ->withProperties(['merged' => $sources->values()->map(fn (Institution $source): array => [
                    'id' => $source->id,
                    'name' => $source->getTranslations('name'),
                ])->all()])->log('institutions_merged');

            RepStatisticsCache::invalidate();
            DB::afterCommit(function () use ($target, $sources, $dutyIds, $holders, $affected, $primaryTenants, $seasonTenantIds): void {
                $primaryTenants->each->forgetLookupCaches();
                $seasonTenantIds->each(fn ($tenantId) => SeasonRewards::forgetTenant((int) $tenantId));
                Cache::forget(HandleInertiaRequests::TENANTS_CACHE_KEY);
                Cache::tags([ContentPartResolver::CACHE_TAG])->flush();
                Cache::tags(['documents'])->flush();
                GanttTimelineBounds::forget();
                foreach ($sources as $source) {
                    $source->unsearchable();
                    Institution::removeFromPublicSearch($source->id);
                }
                $target->refresh()->searchable();
                $target->syncPublicSearchIndex();
                Duty::query()->whereKey($dutyIds)->chunkById(200, fn ($rows) => $rows->searchable());
                User::query()->whereKey($holders->unique()->values()->all())->chunkById(200, fn ($rows) => $rows->searchable());
                Document::query()->whereKey($affected['documents']->all())->chunkById(200, fn ($rows) => $rows->searchable());
                InstitutionCheckIn::query()->whereKey($affected['checkIns'])->chunkById(200, fn ($rows) => $rows->searchable());
                Meeting::query()->whereKey($affected['meetings']->values()->all())->each(function (Meeting $meeting): void {
                    $meeting->refreshTitle();
                    $meeting->searchable();
                    $meeting->syncPublicSearchIndex();
                    $meeting->agendaItems()->withSearchableRelations()->get()->searchable();
                });
                QueueMailingListSync::queueSync();
            });

            return $target;
        }, 3);
    }

    public static function mayMergeSource(User $actor, Institution $source): bool
    {
        return ! $source->trashed()
            && ($source->tenant_id !== null || app(ModelAuthorizer::class)->allows($actor, 'institutions.forceDelete.*'))
            && $actor->can('forceDelete', $source);
    }

    /** @return list<string> */
    public static function warnings(Institution $target, Institution $source): array
    {
        $warnings = [];
        if ($target->has_public_meetings !== $source->has_public_meetings) {
            $warnings[] = $target->has_public_meetings ? 'meetings_become_public' : 'meetings_become_hidden';
        }
        if ($target->isPubliclyVisible() && ! $source->isPubliclyVisible()) {
            $warnings[] = 'members_become_public';
        }
        if ($source->isArchived()) {
            $warnings[] = 'archived';
        }
        if ($source->tenant_id === null && $target->tenant_id !== null) {
            $warnings[] = 'no_tenant';
        } elseif ($source->tenant_id !== null && $target->tenant_id === null) {
            $warnings[] = 'loses_tenant';
        }

        return $warnings;
    }

    /** @param list<string> $ids */
    private static function moveReferences(Institution $target, Institution $source, array $ids): void
    {
        $from = $source->id;
        $to = $target->id;
        if ($source->isArchived()) {
            DB::table('duties')->where('institution_id', $from)->whereNull('archived_at')
                ->update(['archived_at' => $source->archived_at, 'updated_at' => DB::raw('updated_at')]);
        }
        DB::table('institution_check_ins')->where('institution_id', $from)
            ->update(['tenant_id' => $target->tenant_id, 'updated_at' => DB::raw('updated_at')]);
        foreach (self::REPOINT as [$table, $column]) {
            DB::table($table)->where($column, $from)->update([$column => $to, 'updated_at' => DB::raw('updated_at')]);
        }
        foreach (self::PIVOTS as $table => $keys) {
            MergeRepointer::deduped($table, 'institution_id', $keys, $to, $from);
        }
        $alias = $source->getMorphClass();
        foreach (self::MORPHS as $table => $morphs) {
            foreach ($morphs as $morph) {
                MergeRepointer::morph($table, $morph, null, $alias, $to, $from);
            }
        }
        MergeRepointer::morph('knowledge_item_subjects', 'subject', ['knowledge_item_id'], $alias, $to, $from);
        MergeRepointer::morph('responsibility_grants', 'grantee', ['role_id', 'scope_type', 'scope_id'], $alias, $to, $from);
        MergeRepointer::morph('responsibility_grants', 'scope', ['role_id', 'grantee_type', 'grantee_id'], $alias, $to, $from);

        DB::table('learning_audiences')->where('type', 'institution')->where('source_id', $from)->update(['source_id' => $to]);
        self::moveMailingListSources($from, $to);

        if (filled($source->alias) && $source->alias !== $target->alias
            && ! Institution::query()->whereNotIn('id', $ids)->where('alias', $source->alias)->exists()) {
            foreach (['lt', 'en'] as $locale) {
                $url = $source->publicUrl($locale);
                if ($url !== null) {
                    app(PublicUrlService::class)->recordLegacyUrl($target, $locale, $url);
                }
            }
        }
    }

    private static function moveMailingListSources(string $from, string $to): void
    {
        $rows = MailingListSource::query()->where('type', MailingListSourceType::Institution)
            ->whereIn('source_id', [strtolower($from), strtoupper($from), strtolower($to), strtoupper($to)])
            ->orderBy('id')->lockForUpdate()->get();
        $seen = [];
        foreach ($rows->sortBy(fn (MailingListSource $row): bool => strcasecmp((string) $row->source_id, $to) !== 0) as $row) {
            $signature = json_encode([
                $row->mailing_list_id, $row->address_mode->value, Arr::sortRecursive($row->filters ?? []),
                $row->expires_on?->toDateString(),
            ], JSON_THROW_ON_ERROR);

            if (isset($seen[$signature])) {
                $row->delete();
            } else {
                $row->update(['source_id' => $to]);
                $seen[$signature] = true;
            }
        }
    }

    /** @param list<string> $ids */
    private static function deduplicateGapTasks(Institution $target, array $ids): void
    {
        $tasks = Task::query()->where('taskable_type', $target->getMorphClass())->whereIn('taskable_id', $ids)
            ->where('action_type', ActionType::PeriodicityGap)->whereNull('completed_at')
            ->orderBy('id')->lockForUpdate()->get()
            ->sortBy(fn (Task $task): bool => $task->taskable_id !== $target->id)->values();
        $kept = $tasks->shift();
        if ($kept === null) {
            return;
        }

        $kept->update(['name' => __('tasks.periodicity_gap.name', ['institution' => $target->name])]);
        DB::table('institution_activity_requests')->whereIn('task_id', $tasks->modelKeys())
            ->update(['task_id' => $kept->id, 'updated_at' => DB::raw('updated_at')]);
        $handler = app(PeriodicityGapTaskHandler::class);
        $tasks->each(fn (Task $task) => $handler->cancel($task));
    }

    /**
     * Links between the merged institutions would point the kept one at itself, so they go.
     *
     * @param  list<string>  $ids
     */
    private static function moveSuccessions(string $target, array $ids): void
    {
        DB::table('institution_successions')->whereIn('predecessor_id', $ids)->whereIn('successor_id', $ids)->delete();
        foreach (array_diff($ids, [$target]) as $source) {
            MergeRepointer::deduped('institution_successions', 'predecessor_id', ['successor_id', 'effective_on'], $target, $source);
            MergeRepointer::deduped('institution_successions', 'successor_id', ['predecessor_id', 'effective_on'], $target, $source);
        }
    }

    /** @param list<string> $ids */
    private static function moveCadences(string $target, array $ids): void
    {
        $sources = array_diff($ids, [$target]);
        foreach ($sources as $source) {
            MergeRepointer::deduped('cadence_starts', 'institution_id', ['cadence_id'], $target, $source);
        }

        ResolveCadenceWindows::ensureStartsOrdered(
            ResolveCadenceWindows::shared(),
            CadenceStart::query()->where('institution_id', $target)->get(),
            'source_institution_ids',
        );

        DB::table('institutions')->where('id', $target)->whereIn('cadence_institution_id', $ids)
            ->update(['cadence_institution_id' => null, 'updated_at' => DB::raw('updated_at')]);

        foreach (['duties', 'institutions'] as $table) {
            DB::table($table)->whereIn('cadence_institution_id', $sources)
                ->update(['cadence_institution_id' => $target, 'updated_at' => DB::raw('updated_at')]);
        }
    }

    /** @param list<string> $ids */
    private static function moveLinks(string $target, array $ids): void
    {
        $rows = DB::table('institution_links')->whereIn('source_institution_id', $ids)
            ->orWhereIn('target_institution_id', $ids)->orderBy('id')->lockForUpdate()->get();
        $seen = [];
        foreach ($rows->sortBy(fn (object $row): bool => $row->source_institution_id !== $target && $row->target_institution_id !== $target) as $row) {
            $from = in_array($row->source_institution_id, $ids, true) ? $target : $row->source_institution_id;
            $to = in_array($row->target_institution_id, $ids, true) ? $target : $row->target_institution_id;
            $pair = $from.'|'.$to;
            $passes = json_decode($row->passes ?? 'null', true);
            $details = [$row->kind, (bool) $row->mutual, $passes === null ? null : Arr::sortRecursive($passes)];

            if ($from !== $to && isset($seen[$pair]) && $seen[$pair] !== $details) {
                self::reject('links');
            }
            if ($from === $to || isset($seen[$pair])) {
                DB::table('institution_links')->where('id', $row->id)->delete();

                continue;
            }
            DB::table('institution_links')->where('id', $row->id)->update([
                'source_institution_id' => $from,
                'target_institution_id' => $to,
                'updated_at' => DB::raw('updated_at'),
            ]);
            $seen[$pair] = $details;
        }
    }

    /** @param list<string> $ids */
    private static function moveHandoffs(string $target, array $ids): void
    {
        $rows = DB::table('agenda_item_handoffs')->whereIn('institution_id', $ids)->orderBy('id')->lockForUpdate()->get();
        $seen = [];
        foreach ($rows->sortBy(fn (object $row): bool => $row->institution_id !== $target) as $row) {
            $details = [$row->agenda_item_id, $row->dismissed_at, $row->dismissed_by, $row->notified_at];
            if (isset($seen[$row->origin_item_id])) {
                [$keptId, $keptDetails] = $seen[$row->origin_item_id];
                if ($keptDetails !== $details) {
                    self::reject('handoffs');
                }
                DB::table('comments')->where('commentable_type', MorphMap::alias(AgendaItemHandoff::class))->where('commentable_id', (string) $row->id)
                    ->update(['commentable_id' => (string) $keptId, 'updated_at' => DB::raw('updated_at')]);
                DB::table('agenda_item_handoffs')->where('id', $row->id)->delete();

                continue;
            }
            DB::table('agenda_item_handoffs')->where('id', $row->id)->update(['institution_id' => $target, 'updated_at' => DB::raw('updated_at')]);
            $seen[$row->origin_item_id] = [$row->id, $details];
        }
    }

    private static function reject(string $reason): never
    {
        $message = match ($reason) {
            'tenant' => __('institutions.merge.tenant'),
            'archived' => __('institutions.merge.target_archived'),
            'links' => __('institutions.merge.links'),
            'handoffs' => __('institutions.merge.handoffs'),
            default => __('institutions.merge.invalid'),
        };

        $field = $reason === 'archived' ? 'target_institution_id' : 'source_institution_ids';

        throw ValidationException::withMessages([$field => $message]);
    }
}
