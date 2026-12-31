<?php

namespace App\Actions\Media;

use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Policies\DutiablePolicy;
use App\Services\Duties\DutyAssignmentService;
use App\Services\Media\PersonPhotos;
use Illuminate\Support\Facades\DB;

/** A person chooses where one of their own photos is shown. */
class PlacePersonPhoto
{
    public function __construct(
        private readonly SyncPersonPhoto $sync,
        private readonly PersonPhotos $photos,
        private readonly DutyAssignmentService $assignments,
        private readonly DutiablePolicy $policy,
    ) {}

    /** @param  array{focal_point?: string|null, profile?: bool, terms?: list<array{id: string, slot: string, used: bool}>}  $places */
    public function execute(User $person, int $photoId, array $places): void
    {
        DB::transaction(function () use ($person, $photoId, $places): void {
            $changes = collect($places['terms'] ?? []);
            $ids = $changes->pluck('id')->unique();
            $terms = $person->dutiables()->with('duty')->findMany($ids)->keyBy('id');
            abort_unless($terms->count() === $ids->count() && $terms->every(fn (Dutiable $term): bool => $term->duty !== null), 403);

            // Duties before the person, the order every other term change locks in.
            if ($terms->isNotEmpty()) {
                $this->assignments->lockDuties($terms->pluck('duty'));
            }
            $person = User::query()->lockForUpdate()->findOrFail($person->id);
            foreach ($terms as $term) {
                $dutyId = $term->duty_id;
                $term->refreshForUpdate();
                abort_unless($term->duty_id === $dutyId && $this->policy->updateOwnPhotos($person, $term), 403);
            }

            $photo = $this->photos->library($person)->lockForUpdate()->findOrFail($photoId);
            if (array_key_exists('focal_point', $places)) {
                $this->sync->refocus($photo, $places['focal_point']);
            }
            if (array_key_exists('profile', $places)) {
                $this->place($person, 'profile_photo', $photo->id, $places['profile'], $person);
            }
            foreach ($changes as $change) {
                $this->place($terms[$change['id']], $change['slot'], $photo->id, $change['used'], $person);
            }
        }, attempts: 3);
    }

    private function place(User|Dutiable $owner, string $slot, int $photoId, bool $used, User $actor): void
    {
        // Another photo may have taken the place since the window was opened.
        if (! $used && $owner->{$slot.'_media_id'} !== $photoId) {
            return;
        }

        $this->sync->execute($owner, $slot, $used ? ['id' => $photoId] : null, $actor);
    }
}
