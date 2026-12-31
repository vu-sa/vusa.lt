<?php

namespace App\Actions\Duties;

use App\Actions\Dutiables\EnsureTermsUnchanged;
use App\Actions\Media\SyncPersonPhoto;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Support\Dutiables\DutiablePeriods;
use App\Support\Dutiables\StudyScopeKey;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Applies the staffing wizard's additions, removals and new people to one duty, all or nothing. */
class ApplyDutyUserChanges
{
    public function __construct(
        private readonly DutyAssignmentService $assignments,
        private readonly EnsureTermsUnchanged $ensureTermsUnchanged,
        private readonly SyncPersonPhoto $images,
    ) {}

    /** @param array<string, mixed> $validated */
    public function execute(Duty $duty, ?int $tenantId, array $validated, User $actor): void
    {
        DB::transaction(fn () => $this->apply($duty, $tenantId, $validated, $actor));
    }

    /** @param array<string, mixed> $validated */
    private function apply(Duty $duty, ?int $tenantId, array $validated, User $actor): void
    {
        $this->assignments->lockDuty($duty);
        $this->ensureTermsUnchanged->execute($duty, $tenantId, $validated['expected_terms'] ?? []);

        $changes = collect($validated['user_changes'])->groupBy('action', preserveKeys: true);
        $createdUsers = [];
        foreach ($validated['new_users'] ?? [] as $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
            ]);
            $this->images->fromValidated($user, 'profile_photo', $data, 'profile_photo_media', $actor);
            $createdUsers[$data['temp_id']] = $user->id;
        }

        $removals = $changes->get('remove', collect());
        $additions = $changes->get('add', collect());
        $memberIds = $removals->concat($additions)->pluck('user_id')
            ->map(fn (string $id) => str_starts_with($id, 'new-') ? ($createdUsers[$id] ?? $id) : $id)->unique()->all();
        $members = User::whereKey($memberIds)->orderBy('id')->lockForUpdate()->get();

        $this->assignments->auditMemberships(collect([$duty]), $members, function () use ($duty, $tenantId, $removals, $additions, $actor, $createdUsers): void {
            foreach ($removals as $index => $change) {
                $this->removeMember($duty, $tenantId, $change, "user_changes.$index");
            }

            $windows = [];
            foreach ($additions as $index => $change) {
                $userId = $change['user_id'];
                if (str_starts_with($userId, 'new-')) {
                    $userId = $createdUsers[$userId] ?? null;
                    if ($userId === null) {
                        continue;
                    }
                }

                [$term, $addedDays] = $this->addTerm($duty, $tenantId, $userId, $change, "user_changes.$index.end_date");
                $this->images->termFromValidated($term, $change, $actor);
                $windows = [...$windows, ...$addedDays];
            }

            $this->assignments->enforceTenantQuota($duty, $tenantId, $actor, 'user_changes', $windows);
        }, actor: $actor);
    }

    /** @param array<string, mixed> $change */
    private function removeMember(Duty $duty, ?int $tenantId, array $change, string $attribute): void
    {
        if (str_starts_with($change['user_id'], 'new-')) {
            return;
        }

        $terms = $this->assignments->manualTerms($duty->id, $change['user_id'], $tenantId)->notEnded()
            ->when(isset($change['term_id']), fn ($query) => $query->whereKey($change['term_id']));
        if (! (clone $terms)->exists()) {
            throw ValidationException::withMessages(["$attribute.user_id" => __('dutiables.assign.no_manual_term')]);
        }

        $this->assignments->endTerms($terms, $change['end_date'] ?? null, "$attribute.end_date");
    }

    /**
     * @param  array<string, mixed>  $change
     * @return array{Dutiable, list<array{start_date: string, end_date: string|null}>}
     */
    private function addTerm(Duty $duty, ?int $tenantId, string $userId, array $change, string $attribute): array
    {
        $attributes = Arr::only($change, ['start_date', 'end_date', 'study_program_ids', 'study_degrees', 'languages', 'study_program_note']);
        if (array_key_exists('study_program_note', $attributes)) {
            $attributes['study_program_note'] ??= [];
        }

        // Without a start date, older clients update the running term.
        $existing = isset($attributes['start_date'])
            ? null
            : $this->assignments->wizardTermToEdit($duty, $userId, $tenantId, $change['term_id'] ?? null, lock: true);

        if ($existing === null) {
            $term = $this->assignments->startTerm($duty, $userId, $tenantId, $attributes, audit: false, dateAttribute: $attribute);

            return [$term, [DutiablePeriods::dates($term)]];
        }

        $attributes['start_date'] = $existing->start_date->toDateString();
        $endDate = array_key_exists('end_date', $attributes) ? $attributes['end_date'] : $existing->end_date?->toDateString();
        $this->assignments->validateTermEdit(
            $existing, $attributes['start_date'], $endDate, $tenantId, $attribute,
            scopeKey: $duty->allowsConcurrentTerms() ? StudyScopeKey::forAttributes($attributes, $existing) : null,
        );
        $windows = $this->assignments->addedSeatPeriods($existing, null, $endDate, $tenantId);
        $existing->update($attributes);

        return [$existing, $windows];
    }
}
