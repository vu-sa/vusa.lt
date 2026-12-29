<?php

namespace App\Events;

use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Support\MorphMap;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dispatched whenever a dutiable pivot row is saved or deleted.
 *
 * The event deliberately carries scalars rather than the Dutiable model. It is
 * dispatched on `deleted` as well as `saved`, and its listeners are queued — so a
 * model payload (via SerializesModels) would be re-fetched from a row that no
 * longer exists, throwing ModelNotFoundException before the listener ever ran.
 */
class DutiableChanged
{
    use Dispatchable;

    /** The pivot row's own id. */
    public readonly string $dutiableRowId;

    public readonly string $dutyId;

    public readonly ?string $previousDutyId;

    /** The morph type of the holder: User, Contact, etc. */
    public readonly string $dutiableType;

    /** The holder's id — `dutiable_id` on the pivot. */
    public readonly string $modelId;

    public readonly ?string $viaDutiableId;

    public readonly bool $wasDeleted;

    /** @var list<array{duty_id: string, start_date: string, end_date: ?string}> */
    public readonly array $agendaTermWindows;

    /**
     * Note the model-typed parameter: Eloquent's `$dispatchesEvents` always
     * constructs the event with exactly one argument, the model itself. Only
     * attributes are read here — no relation walks — because this runs inside
     * AccessChangeAnalyzer's open transaction on every save and delete.
     */
    public function __construct(Dutiable $dutiable)
    {
        $this->dutiableRowId = (string) $dutiable->id;
        $this->dutyId = $dutiable->duty_id;
        $this->previousDutyId = $dutiable->exists && $dutiable->isDirty('duty_id') ? $dutiable->getOriginal('duty_id') : null;
        $this->dutiableType = $dutiable->dutiable_type;
        $this->modelId = (string) $dutiable->dutiable_id;
        $this->viaDutiableId = $dutiable->via_dutiable_id;

        // Eloquent clears `exists` in performDeleteOnModel() *before* firing the
        // `deleted` event, so this is the delete signal. It has to be captured now:
        // by the time a queued listener runs, the row is gone.
        $this->wasDeleted = ! $dutiable->exists;
        $this->agendaTermWindows = $this->agendaTermWindows($dutiable);
    }

    /** @return list<array{duty_id: string, start_date: string, end_date: ?string}> */
    private function agendaTermWindows(Dutiable $dutiable): array
    {
        $windows = [];
        $userType = MorphMap::alias(User::class);
        $isEdited = $dutiable->isDirty(['duty_id', 'dutiable_id', 'dutiable_type', 'start_date', 'end_date']);

        if (($this->wasDeleted || $isEdited) && $this->dutiableType === $userType) {
            $windows[] = [
                'duty_id' => $this->dutyId,
                'start_date' => $dutiable->start_date->toDateString(),
                'end_date' => $dutiable->end_date?->toDateString(),
            ];
        }

        if ($isEdited && ! $this->wasDeleted && $dutiable->getOriginal('dutiable_type') === $userType) {
            $windows[] = [
                'duty_id' => $dutiable->getOriginal('duty_id'),
                'start_date' => $dutiable->getOriginal('start_date')->toDateString(),
                'end_date' => $dutiable->getOriginal('end_date')?->toDateString(),
            ];
        }

        return $windows;
    }
}
