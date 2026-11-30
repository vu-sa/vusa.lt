<?php

namespace App\Services;

use App\Actions\ResolveOrnamentKinds;
use App\Models\AdventDoor;
use App\Models\TreeOrnament;
use App\Models\User;
use App\Settings\SeasonSettings;
use App\Support\AdventCalendar;
use App\Support\OrnamentLooks;
use App\Support\Season;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Enums\ActivityEvent;

class SeasonTreeService
{
    private const array LOOKS = ['finish' => 'plywood', 'cord' => 'twine', 'border' => 'straw'];

    public function __construct(private readonly Season $season, private readonly SeasonSettings $settings, private readonly SeasonRewards $rewards) {}

    /** @param array{kind: string, color: string|null, second_color?: string|null, finish?: string, cord?: string, border?: string, string_length: int|string, x: int|float|string, y: int|float|string} $data */
    public function save(User $user, int $year, array $data): TreeOrnament
    {
        return DB::transaction(function () use ($user, $year, $data): TreeOrnament {
            // Lock the owner too: there is no ornament row to lock on the first hang.
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->ensureOpen($year);
            $ornament = TreeOrnament::query()->where('year', $year)->where('user_id', $user->id)->lockForUpdate()->first();

            if (($ornament === null || $ornament->kind !== $data['kind'])
                && ! in_array($data['kind'], ResolveOrnamentKinds::execute($user, $year), true)) {
                throw ValidationException::withMessages(['kind' => __('season-tree.kind_unavailable')]);
            }

            $data += ($ornament?->only(array_keys(self::LOOKS)) ?? self::LOOKS) + ['second_color' => null];
            if (! in_array($data['kind'], ResolveOrnamentKinds::LOGOS, true)) {
                $data['finish'] = self::LOOKS['finish'];
            }

            $this->ensureLooksEarned($user, $year, $ornament, $data);

            $ornament ??= new TreeOrnament(['year' => $year, 'user_id' => $user->id, 'hung_at' => now()]);
            $ornament->fill($data);

            if ($ornament->exists && $ornament->isDirty(['kind', 'color', 'second_color', 'finish', 'cord', 'string_length', 'x', 'y'])
                && now()->greaterThanOrEqualTo($ornament->hung_at->addMinutes($this->settings->ornament_adjust_minutes))) {
                if (now()->lessThan($ornament->hung_at->addHours($this->settings->ornament_cooldown_hours))) {
                    throw ValidationException::withMessages(['ornament' => __('season-tree.cooldown')]);
                }

                $ornament->hung_at = now()->toImmutable();
            }

            $ornament->save();

            if ($ornament->wasRecentlyCreated || $ornament->wasChanged(['kind', 'color', 'second_color', 'finish'])) {
                DB::afterCommit(fn () => TreeOrnamentPresenter::forgetBadges($year));
            }

            return $ornament;
        });
    }

    /** The card: its greeting and, when given, its border. Neither moves the ornament nor starts its cooldown. */
    public function greeting(User $user, int $year, ?string $greeting, ?string $border = null): TreeOrnament
    {
        return DB::transaction(function () use ($user, $year, $greeting, $border): TreeOrnament {
            $this->ensureOpen($year);
            $ornament = TreeOrnament::query()->where('year', $year)->where('user_id', $user->id)->lockForUpdate()->first();
            abort_if($ornament === null, 403, __('season-tree.hang_first'));

            if ($border !== null && $border !== $ornament->border
                && ! in_array($border, OrnamentLooks::allowed($this->rewards->tiers($user, $year))['border'], true)) {
                throw ValidationException::withMessages(['border' => __('season-tree.look_unavailable')]);
            }

            $ornament->update([
                'greeting' => $greeting,
                'border' => $border ?? $ornament->border,
                ...($greeting === null ? ['greeting_hidden_at' => null] : []),
            ]);

            return $ornament;
        });
    }

    /** @return array{id: string, hearts: int, hearted: bool} */
    public function toggleHeart(User $user, TreeOrnament $ornament): array
    {
        return DB::transaction(function () use ($user, $ornament): array {
            $ornament = TreeOrnament::query()->whereKey($ornament->id)->lockForUpdate()->firstOrFail();
            $this->ensureOpen($ornament->year);
            abort_if($ornament->user_id === $user->id, 403);
            $heart = $ornament->hearts()->where('user_id', $user->id)->first();

            if ($heart === null) {
                $ornament->hearts()->create(['user_id' => $user->id]);
            } else {
                $heart->delete();
            }

            return ['id' => (string) $ornament->id, 'hearts' => $ornament->hearts()->count(), 'hearted' => $heart === null];
        });
    }

    public function toggleGreetingVisibility(User $user, TreeOrnament $ornament): TreeOrnament
    {
        abort_unless($user->isSuperAdmin(), 403);

        return DB::transaction(function () use ($user, $ornament): TreeOrnament {
            $ornament = TreeOrnament::query()->whereKey($ornament->id)->lockForUpdate()->firstOrFail();
            $ornament->update(['greeting_hidden_at' => $ornament->greeting_hidden_at === null ? now() : null]);
            activity()->performedOn($ornament)->causedBy($user)->event(ActivityEvent::Updated)
                ->withProperties(['greeting_hidden' => $ornament->greeting_hidden_at !== null])
                ->log('season-tree.greeting_visibility_changed');

            return $ornament;
        });
    }

    /**
     * Opens a calendar door: its ornament joins the opener's collection. Doors keep opening after the
     * tree locks, until the season ends; opening one twice is harmless.
     *
     * @return array{day: int, kind: string, opened_at: string, allowedKinds: list<string>}
     */
    public function openDoor(User $user, int $year, int $day): array
    {
        $current = $this->season->current();

        if ($current === null || $current->year !== $year || ! AdventCalendar::canOpen($current, $day, now())) {
            throw ValidationException::withMessages(['day' => __('season-tree.door_shut')]);
        }

        $door = AdventDoor::query()->createOrFirst(['year' => $year, 'user_id' => $user->id, 'day' => $day], ['opened_at' => now()]);

        return [
            'day' => $day,
            'kind' => (string) AdventCalendar::kindFor($day),
            'opened_at' => $door->opened_at->toIso8601String(),
            'allowedKinds' => ResolveOrnamentKinds::execute($user, $year),
        ];
    }

    /** A look already on the ornament stays; a newly picked one must be earned. */
    private function ensureLooksEarned(User $user, int $year, ?TreeOrnament $ornament, array $data): void
    {
        $changed = array_filter(array_keys(self::LOOKS), fn (string $look): bool => $ornament?->{$look} !== $data[$look]);

        if ($changed === []) {
            return;
        }

        // Skip querying rewards under the user row lock when every changed look is already open to everyone.
        $everyone = OrnamentLooks::allowed([]);
        $needsTier = array_filter($changed, fn (string $look): bool => ! in_array($data[$look], $everyone[$look], true));

        if ($needsTier === []) {
            return;
        }

        $allowed = OrnamentLooks::allowed($this->rewards->tiers($user, $year));

        foreach ($needsTier as $look) {
            if (! in_array($data[$look], $allowed[$look], true)) {
                throw ValidationException::withMessages([$look => __('season-tree.look_unavailable')]);
            }
        }
    }

    private function ensureOpen(int $year): void
    {
        $current = $this->season->current();

        if ($current === null || $current->year !== $year || $current->treeLocked(now())) {
            throw ValidationException::withMessages(['year' => __('season-tree.closed')]);
        }
    }
}
