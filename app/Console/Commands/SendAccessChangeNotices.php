<?php

namespace App\Console\Commands;

use App\Actions\GetRecentAccessChanges;
use App\Actions\Notifications\RecordNotificationDelivery;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Notifications\AccessChangedNotification;
use App\Support\MorphMap;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * The Pradžia band and access history read the same effective dates as these notices (U14).
 */
#[Description('Notify users of duty starts and ends effective in the last three days')]
#[Signature('notifications:access-changes')]
class SendAccessChangeNotices extends Command
{
    public function handle(): int
    {
        $today = Carbon::today();
        $lookbackDays = 2;
        $from = $today->copy()->subDays($lookbackDays);

        $userIds = Dutiable::query()
            ->where('dutiable_type', MorphMap::alias(User::class))
            ->where(function ($query) use ($from, $today): void {
                $query->whereBetween('start_date', [$from->toDateString(), $today->toDateString()])
                    ->orWhereBetween('end_date', [$from->copy()->subDay()->toDateString(), $today->copy()->subDay()->toDateString()]);
            })
            ->distinct()
            ->pluck('dutiable_id');

        $sent = 0;
        $failed = false;

        User::query()->whereIn('id', $userIds)->each(function (User $user) use ($today, $lookbackDays, &$sent, &$failed): void {
            try {
                $changesByDate = collect(GetRecentAccessChanges::execute($user, $lookbackDays, $today))->groupBy('effectiveOn');

                foreach ($changesByDate as $date => $changes) {
                    $key = AccessChangedNotification::key($date);

                    if ($user->notifications()->where('data->object->id', $key)->exists()) {
                        continue;
                    }

                    $sent += RecordNotificationDelivery::each([fn (): bool => RecordNotificationDelivery::execute(
                        "{$key}:{$user->id}",
                        fn () => $user->notify(new AccessChangedNotification($changes->all(), $date)),
                    )]);
                }
            } catch (Throwable $exception) {
                report($exception);
                $failed = true;
            }
        });

        $this->info("Sent {$sent} access change notifications.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
