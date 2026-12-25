<?php

namespace App\Models\Traits;

use App\Jobs\SyncMeetingOutcomeIndex;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Tasks\Subscribers\MeetingTaskSubscriber;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Events\NullDispatcher;

/**
 * Someone's word that an agenda item is fully recorded; editing what was confirmed takes it back.
 *
 * @phpstan-require-extends AgendaItem
 */
trait HasConfirmation
{
    /** @return BelongsTo<User, $this> */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function clearConfirmation(): bool
    {
        if ($this->confirmed_at === null && $this->confirmed_by === null) {
            return false;
        }

        return $this->update(['confirmed_at' => null, 'confirmed_by' => null]);
    }

    private function invalidateChangedConfirmation(): void
    {
        if (! $this->exists || ($this->isDirty('confirmed_at') && $this->confirmed_at !== null)) {
            return;
        }

        // The form sends every field, so an empty one must equal a key that was never saved.
        $answers = fn (mixed $data): array => collect($data)->reject(fn (?string $answer): bool => blank($answer))->sortKeys()->all();

        if (! $this->isDirty(['type', 'template']) && $answers($this->template_data) === $answers($this->getOriginal('template_data'))) {
            return;
        }

        if ($this->getRawOriginal('confirmed_at') === null) {
            // The editor may have loaded this row before someone else confirmed it.
            $current = static::query()->whereKey($this->getKey())->first(['confirmed_at', 'confirmed_by']);
            $this->confirmed_at = $current?->confirmed_at;
            $this->confirmed_by = $current?->confirmed_by;
            $this->syncOriginalAttributes(['confirmed_at', 'confirmed_by']);
        }

        $this->confirmed_at = null;
        $this->confirmed_by = null;
    }

    /** Quiet saves fire no events, so the listeners that refresh the index and the task never run. */
    private function refreshAfterQuietReopening(): void
    {
        if (! static::getEventDispatcher() instanceof NullDispatcher) {
            return;
        }

        SyncMeetingOutcomeIndex::dispatch($this->meeting_id);
        if (! static::isIgnoringTouch()) {
            app(MeetingTaskSubscriber::class)->refreshAgendaProgress($this->meeting);
        }
    }
}
