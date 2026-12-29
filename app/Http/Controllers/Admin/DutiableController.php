<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Dutiables\AssignBaseTerm;
use App\Actions\Media\SyncImageMedia;
use App\Http\Controllers\AdminController;
use App\Http\Requests\Dutiables\DestroyDutiableRequest;
use App\Http\Requests\StoreDutiableRequest;
use App\Http\Requests\UpdateDutiableRequest;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Support\Dutiables\DutiablePeriods;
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
    public function store(StoreDutiableRequest $request, SyncImageMedia $syncImage, DutyAssignmentService $assignments): RedirectResponse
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

            $syncImage->fromValidated($dutiable, 'photo', $request->validated(), 'photo_media', $request->user());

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
        if (! $moving) {
            unset($data['duty_id']);
        }

        $actor = $request->user();
        $mutation = fn () => DB::transaction(function () use ($dutiable, $assignments, $actor, $data, $sourceId, $targetId, $moving): void {
            $source = Duty::withTrashed()->findOrFail($sourceId);
            $duty = $moving ? Duty::withTrashed()->find($targetId) : $source;
            if ($duty === null) {
                throw ValidationException::withMessages(['duty_id' => __('dutiables.assign.duty_deleted')]);
            }

            $affectedDuties = $moving
                ? $this->lockMoveDuties($dutiable, $source, $duty, $assignments)
                : collect([$source]);
            if (! $moving) {
                $assignments->lockDuty($source);
            }
            $dutiable->refreshForUpdate();
            if ($dutiable->duty_id !== $sourceId) {
                throw ValidationException::withMessages(['duty_id' => __('dutiables.assign.move_stale')]);
            }
            $this->authorize('manageDutiable', $dutiable);

            $storedStart = $dutiable->start_date->toDateString();
            $storedEnd = $dutiable->end_date?->toDateString();
            $storedTenant = $dutiable->tenant_id;

            if ($dutiable->via_dutiable_id !== null) {
                unset($data['start_date'], $data['end_date'], $data['tenant_id']);
            } else {
                if (isset($data['tenant_id'])) {
                    $data['tenant_id'] = (int) $data['tenant_id'];
                }
                if (($data['start_date'] ?? $storedStart) === $storedStart) {
                    unset($data['start_date']);
                }
                if (array_key_exists('end_date', $data) && $data['end_date'] === $storedEnd) {
                    unset($data['end_date']);
                }
                if (array_key_exists('tenant_id', $data) && $data['tenant_id'] === $storedTenant) {
                    unset($data['tenant_id']);
                }
            }

            $endDate = array_key_exists('end_date', $data) ? $data['end_date'] : $storedEnd;
            $tenantId = array_key_exists('tenant_id', $data) ? $data['tenant_id'] : $storedTenant;
            $attribute = $moving ? 'duty_id' : (array_key_exists('tenant_id', $data) ? 'tenant_id' : 'end_date');
            $termChanged = Arr::hasAny($data, ['start_date', 'end_date', 'tenant_id']);
            if ($moving) {
                // A seat counted toward another padalinys means nothing on a duty that offers it none.
                if (! array_key_exists('tenant_id', $data) && ! $duty->assignableTenants()->whereKey($tenantId)->exists()) {
                    $tenantId = null;
                }
                $tenantId = $assignments->validateTermMove($dutiable, $source, $duty, $data['start_date'] ?? null, $endDate, $tenantId, $actor);
                $data['duty_id'] = $duty->id;
                $data['tenant_id'] = $tenantId;
                if (! isset($data['start_date'])) {
                    unset($data['start_date']);
                }
            } elseif ($termChanged) {
                $assignments->validateTermEdit($dutiable, $data['start_date'] ?? null, $endDate, $tenantId, $attribute);
            }
            $windows = $assignments->addedSeatPeriods($dutiable, $data['start_date'] ?? null, $endDate, $tenantId, $moving ? $duty->id : null);

            $affectedDuties = $affectedDuties->concat($duty->exOfficioTargetDuties);
            $members = collect([$dutiable->user])->filter()->values();
            $assignments->auditMemberships($affectedDuties, $members, function () use ($dutiable, $duty, $data, $actor, $assignments, $tenantId, $attribute, $windows, $moving): void {
                if ($moving) {
                    $assignments->endTerms($dutiable->derivedDutiables()->getQuery()->notEnded()
                        ->where('ended_by_institution_deactivation', false)
                        ->whereNotIn('duty_id', $duty->exOfficioTargetDuties->modelKeys()), actor: $actor);
                }
                $dutiable->fill(Arr::except($data, ['photo_media']))->save();
                $assignments->enforceTenantQuota($duty, $tenantId, $actor, $attribute, $windows);

                if (! $moving) {
                    app(SyncImageMedia::class)->fromValidated($dutiable, 'photo', $data, 'photo_media', $actor);
                }
            }, actor: $actor);
        });

        $couldAffectSelf = $this->affectsActingUser($dutiable, $request);

        if ($warning = $this->guardSelfLockout($actor, $couldAffectSelf, $request, $mutation)) {
            return $warning;
        }

        $response = $this->savedResponse('updated', $dutiable->tenant_id, $dutiable->dutiable_id);
        if ($moving) {
            $dutiable->unsetRelation('duty');
            app(SyncImageMedia::class)->fromValidated($dutiable, 'photo', $data, 'photo_media', $actor);
            $destination = $dutiable->duty !== null && $actor->can('view', $dutiable->duty)
                ? route('duties.show', $dutiable->duty_id)
                : route('dashboard');
            $response->setTargetUrl($destination);
        }

        return $response;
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
