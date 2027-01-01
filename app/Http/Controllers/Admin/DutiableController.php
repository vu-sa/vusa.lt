<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Dutiables\AssignBaseTerm;
use App\Actions\Media\SyncPersonPhoto;
use App\Http\Controllers\AdminController;
use App\Http\Requests\Dutiables\DestroyDutiableRequest;
use App\Http\Requests\StoreDutiableRequest;
use App\Http\Requests\UpdateDutiableRequest;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Services\Media\PersonPhotos;
use App\Support\Dutiables\DutiablePeriods;
use App\Support\Dutiables\StudyScopeKey;
use App\Support\MorphMap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DutiableController extends AdminController
{
    /**
     * Whether the given dutiable belongs to the currently authenticated user,
     * meaning a change to it could affect their own access.
     */
    private function affectsActingUser(Dutiable $dutiable, Request $request): bool
    {
        // Super admins short-circuit every permission, so duty changes can never
        // lock them out — no need to analyze.
        if ($request->user()->isSuperAdmin()) {
            return false;
        }

        return $dutiable->dutiable_type === MorphMap::alias(User::class)
            && (string) $dutiable->dutiable_id === (string) $request->user()->id;
    }

    // Authorized in StoreDutiableRequest: the duty and member named in the body.
    public function store(StoreDutiableRequest $request, SyncPersonPhoto $syncImage, DutyAssignmentService $assignments): RedirectResponse
    {
        $data = $request->safe();
        $duty = Duty::query()->whereKey($data['duty_id'])->firstOrFail();
        $tenantId = $request->delegatedTenantId();

        $userId = DB::transaction(function () use ($request, $data, $duty, $tenantId, $syncImage, $assignments): string {
            $base = $data->boolean('add_base_term') ? $duty->baseDuty()->first() : null;
            $assignments->lockDuties($base === null ? collect([$duty]) : collect([$duty, $base]));
            $duty->refreshForUpdate();
            $userId = $request->isCreatingMember()
                ? User::create([
                    'name' => $data['new_user']['name'],
                    'email' => $data['new_user']['email'] ?? null,
                    'phone' => $data['new_user']['phone'] ?? null,
                ])->id
                : $data['user_id'];

            User::query()->lockForUpdate()->findOrFail($userId);

            if ($data->boolean('add_base_term')) {
                AssignBaseTerm::execute(
                    $duty, User::findOrFail($userId), $request->user(),
                    $data->only(['start_date', 'end_date']), $request->isCreatingMember(),
                );
            }

            $dutiable = $assignments->startTerm($duty, $userId, $tenantId, [
                ...$data->only([
                    'start_date', 'end_date', 'study_program_ids', 'study_degrees', 'study_program_note', 'languages',
                    'additional_email', 'description',
                ]),
                'use_original_duty_name' => $data['use_original_duty_name'] ?? false,
            ], actor: $request->user());

            if (! $request->choosesQuotaTenant() && ($dutiable->end_date === null || $dutiable->end_date->gte(today()))) {
                $assignments->enforceTenantQuota($duty, $tenantId, $request->user(), 'user_id', [DutiablePeriods::dates($dutiable)]);
            }

            $syncImage->termFromValidated($dutiable, $request->validated(), $request->user());

            return $userId;
        });

        return $this->savedResponse('created', $tenantId, $userId);
    }

    /**
     * The standalone edit page is gone (Decision O21): a term is edited in the Priskirti sheet
     * on its duty's record, which opens itself for `?dutiable=`.
     *
     * @deprecated Kept for bookmarks, mail links and the timeline's `edit_url`; remove once they open the occupancy sheet instead.
     */
    #[Authorize('manageDutiable', 'dutiable')]
    public function edit(Dutiable $dutiable): RedirectResponse
    {
        return redirect()->route('duties.show', ['duty' => $dutiable->duty_id, 'dutiable' => $dutiable->id]);
    }

    // UpdateDutiableRequest also authorizes the target duty when moving the period.
    #[Authorize('manageDutiable', 'dutiable')]
    public function update(Dutiable $dutiable, UpdateDutiableRequest $request, DutyAssignmentService $assignments): RedirectResponse
    {
        $data = $request->validated();
        $sourceId = $dutiable->duty_id;
        $targetId = $data['duty_id'] ?? $sourceId;
        $moving = strcasecmp($sourceId, $targetId) !== 0;
        unset($data['duty_id']);

        $actor = $request->user();
        $mutation = fn () => DB::transaction(fn () => $this->persistTermUpdate(
            $dutiable, $assignments, $actor, $data, $sourceId, $moving ? $targetId : null,
        ));

        if ($warning = $this->guardSelfLockout($actor, $this->affectsActingUser($dutiable, $request), $request, $mutation)) {
            return $warning;
        }

        $response = $this->savedResponse('updated', $dutiable->tenant_id, $dutiable->dutiable_id);
        if ($moving) {
            $destination = $dutiable->duty !== null && $actor->can('view', $dutiable->duty)
                ? route('duties.show', $dutiable->duty_id)
                : route('dashboard');
            $response->setTargetUrl($destination);
        }

        return $response;
    }

    /** @param array<string, mixed> $data */
    private function persistTermUpdate(Dutiable $term, DutyAssignmentService $assignments, User $actor, array $data, string $sourceId, ?string $targetId): void
    {
        $source = Duty::withTrashed()->findOrFail($sourceId);
        $moving = $targetId !== null;
        $duty = $moving ? Duty::withTrashed()->find($targetId) : $source;
        if ($duty === null) {
            throw ValidationException::withMessages(['duty_id' => __('dutiables.assign.duty_deleted')]);
        }

        if ($moving) {
            $affectedDuties = $this->lockMoveDuties($term, $source, $duty, $assignments);
        } else {
            $assignments->lockDuty($source);
            $affectedDuties = collect([$source]);
        }

        if (Arr::hasAny($data, ['photo_media', 'curator_lead_photo_media'])) {
            User::withTrashed()->lockForUpdate()->findOrFail($term->dutiable_id);
        }
        $term->refreshForUpdate();
        if ($term->duty_id !== $sourceId) {
            throw ValidationException::withMessages(['duty_id' => __('dutiables.assign.move_stale')]);
        }
        $this->authorize('manageDutiable', $term);

        $data = $this->changedTermAttributes($term, $data, $moving);
        $endDate = array_key_exists('end_date', $data) ? $data['end_date'] : $term->end_date?->toDateString();
        $tenantId = array_key_exists('tenant_id', $data) ? $data['tenant_id'] : $term->tenant_id;
        $attribute = $moving ? 'duty_id' : (array_key_exists('tenant_id', $data) ? 'tenant_id' : 'end_date');
        $scopeKey = $duty->allowsConcurrentTerms() ? StudyScopeKey::forAttributes($data, $term) : null;
        if ($moving) {
            $tenantId = $assignments->validateTermMove($term, $source, $duty, $data['start_date'] ?? null, $endDate, $tenantId, $actor,
                explicitTenant: array_key_exists('tenant_id', $data), scopeKey: $scopeKey);
            $data['duty_id'] = $duty->id;
            $data['tenant_id'] = $tenantId;
        } elseif (Arr::hasAny($data, ['start_date', 'end_date', 'tenant_id'])
            || ($duty->allowsConcurrentTerms() && Arr::hasAny($data, ['study_program_ids', 'study_degrees', 'study_program_note']))) {
            $assignments->validateTermEdit($term, $data['start_date'] ?? null, $endDate, $tenantId, $attribute, scopeKey: $scopeKey);
        }
        $windows = $assignments->addedSeatPeriods($term, $data['start_date'] ?? null, $endDate, $tenantId, $moving ? $duty->id : null);

        $affectedDuties = $affectedDuties->concat($duty->exOfficioTargetDuties);
        $members = collect([$term->user])->filter()->values();
        $assignments->auditMemberships($affectedDuties, $members, function () use ($term, $duty, $data, $actor, $assignments, $tenantId, $attribute, $windows, $moving): void {
            if ($moving) {
                $assignments->endTerms($term->derivedDutiables()->getQuery()->notEnded()
                    ->where('ended_by_institution_deactivation', false)
                    ->whereNotIn('duty_id', $duty->exOfficioTargetDuties->modelKeys()), actor: $actor);
                $term->setRelation('duty', $duty);
                if (! app(PersonPhotos::class)->takesCuratorLeadPhoto($duty)) {
                    $term->curator_lead_photo_media_id = null;
                }
            }
            $term->fill(Arr::except($data, ['photo_media', 'curator_lead_photo_media']))->save();
            $assignments->enforceTenantQuota($duty, $tenantId, $actor, $attribute, $windows);
            app(SyncPersonPhoto::class)->termFromValidated($term, $data, $actor);
        }, actor: $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function changedTermAttributes(Dutiable $term, array $data, bool $moving): array
    {
        if ($term->via_dutiable_id !== null) {
            return Arr::except($data, ['start_date', 'end_date', 'tenant_id']);
        }

        if (isset($data['tenant_id'])) {
            $data['tenant_id'] = (int) $data['tenant_id'];
        }
        if (($data['start_date'] ?? $term->start_date->toDateString()) === $term->start_date->toDateString()) {
            unset($data['start_date']);
        }
        if (array_key_exists('end_date', $data) && $data['end_date'] === $term->end_date?->toDateString()) {
            unset($data['end_date']);
        }
        if (! $moving && array_key_exists('tenant_id', $data) && $data['tenant_id'] === $term->tenant_id) {
            unset($data['tenant_id']);
        }

        return $data;
    }

    /** @return Collection<int, Duty> */
    private function lockMoveDuties(Dutiable $term, Duty $source, Duty $target, DutyAssignmentService $assignments): Collection
    {
        $derivedDuties = Duty::withTrashed()->whereIn('id', $term->derivedDutiables()->select('duty_id'))->get();
        $base = $target->baseDuty()->withTrashed()->first();
        $duties = collect([$source, $target])->concat($derivedDuties)->concat(collect([$base])->filter());
        $institutions = $assignments->lockDuties($duties);

        $context = [$source->institution_id, $target->institution_id, $target->base_duty_id];
        $source->refreshForUpdate();
        $target->refreshForUpdate();
        if ($context !== [$source->institution_id, $target->institution_id, $target->base_duty_id]) {
            throw ValidationException::withMessages(['duty_id' => __('dutiables.assign.move_stale')]);
        }
        $target->setRelation('archiveInstitution', $institutions->get($target->institution_id));

        return collect([$source, $target])->concat($derivedDuties);
    }

    /**
     * A padalinys's admins cannot edit a quota seat if its member has no non-ended term
     * in that padalinys (DutyPolicy::managePeople).
     */
    private function savedResponse(string $action, ?int $tenantId, string $userId): RedirectResponse
    {
        $response = back()->with('success', $this->entityMessage($action, 'dutiable'));
        $member = $tenantId !== null ? User::query()->find($userId) : null;

        if ($member === null || $member->current_or_upcoming_tenants()->where('tenants.id', $tenantId)->exists()) {
            return $response;
        }

        return $response->with('toast_description', __('dutiables.assign.quota_tenant_not_member', [
            'name' => $member->name,
            'tenant' => Tenant::query()->whereKey($tenantId)->value('shortname') ?? (string) $tenantId,
        ]));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('manageDutiable', 'dutiable')]
    public function destroy(DestroyDutiableRequest $request, Dutiable $dutiable, DutyAssignmentService $assignments)
    {
        $user = $dutiable->dutiable;

        $mutation = fn () => DB::transaction(function () use ($dutiable, $assignments, $request): void {
            $duty = $dutiable->duty()->withTrashed()->firstOrFail();
            $derivedDutyIds = $dutiable->derivedDutiables()->select('duty_id');
            $affectedDuties = Duty::withTrashed()->whereIn('id', $derivedDutyIds)->get()->push($duty);
            $assignments->lockDuties($affectedDuties);
            $dutiable->refreshForUpdate();
            $this->authorize('manageDutiable', $dutiable);
            $members = collect([$dutiable->user])->filter()->values();
            $assignments->auditMemberships($affectedDuties, $members,
                fn () => $dutiable->delete(), actor: $request->user());
        });

        if ($warning = $this->guardSelfLockout($request->user(), $this->affectsActingUser($dutiable, $request), $request, $mutation)) {
            return $warning;
        }

        $message = $this->entityMessage('deleted', 'dutiable');

        // The timeline deletes rows in place and must not be navigated away from; a request
        // that came from the (now retired) standalone page has to leave, because its record is gone.
        return $request->safe()->boolean('stay')
            ? back()->with('success', $message)
            : redirect()->route('users.show', $user)->with('success', $message);
    }
}
