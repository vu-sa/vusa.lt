<?php

namespace App\Actions\Reservations;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class ReservationMergeSelection
{
    /** @param Collection<int, Reservation> $sources */
    private function __construct(public Reservation $target, public Collection $sources, private User $actor) {}

    /** @param list<string> $sourceIds */
    public static function resolve(User $actor, string $targetId, array $sourceIds, bool $lock = false): self
    {
        $records = Reservation::query()->with(['users' => fn ($users) => $users->withTrashed(), 'resources', 'bookingItems', ...Reservation::TENANT_RELATIONS])
            ->whereKey([$targetId, ...$sourceIds])->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $target = $records->find($targetId);
        $sources = $records->except([$targetId]);

        if ($target === null || $sources->count() !== count($sourceIds)) {
            throw ValidationException::withMessages(['preview_token' => __('reservations.merge.stale')]);
        }

        $gate = Gate::forUser($actor);
        $gate->authorize('view', $target);
        $gate->authorize('update', $target);
        foreach ($sources as $source) {
            $gate->authorize('view', $source);
            $gate->authorize('delete', $source);
        }

        return new self($target, $sources, $actor);
    }

    /** @return array{description: ?string, participants: list<array{id: string, name: string, profile_photo_path: string|null, deleted: bool}>, records: list<array{id: string, name: string, gains: list<string>}>, preview_token: string} */
    public function preview(): array
    {
        $records = collect([$this->target, ...$this->sources]);
        $participants = $records->flatMap(fn (Reservation $record) => $record->users)->unique('id')->sortBy('name');

        return [
            'description' => $this->target->description,
            'participants' => $participants->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'profile_photo_path' => $user->profile_photo_path,
                'deleted' => $user->trashed(),
            ])->values()->all(),
            'records' => $records->map(fn (Reservation $record) => [
                'id' => $record->id,
                'name' => $record->name,
                'gains' => $participants->reject(fn (User $user): bool => $user->trashed())->whereNotIn('id', $record->users->modelKeys())->pluck('name')->values()->all(),
            ])->values()->all(),
            'preview_token' => $this->token(),
        ];
    }

    public function token(): string
    {
        $snapshot = collect([$this->target, ...$this->sources])->map(fn (Reservation $record) => [
            $record->id, $record->name, $record->description, $record->users->sortBy('id')->pluck('name', 'id')->all(),
        ])->all();

        return hash_hmac('sha256', json_encode([$this->actor->id, $snapshot], JSON_THROW_ON_ERROR), config('app.key'));
    }
}
