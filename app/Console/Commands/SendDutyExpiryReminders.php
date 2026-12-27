<?php

namespace App\Console\Commands;

use App\Actions\Notifications\RecordNotificationDelivery;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Notifications\DutyExpiringNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

#[Description('Send due and recently missed 30-day duty expiry reminders')]
#[Signature('notifications:duty-expiry-reminders')]
class SendDutyExpiryReminders extends Command
{
    /**
     * Fixed at 30 days - no configuration needed.
     */
    protected const REMINDER_DAYS = 30;

    public function handle(): int
    {
        $targetDate = Carbon::today()->addDays(self::REMINDER_DAYS);

        $expiringDutiables = Dutiable::query()
            ->with(['duty', 'dutiable'])
            // An ex officio seat ends with its source, which sends its own reminder.
            ->whereNull('via_dutiable_id')
            ->whereBetween('end_date', [$targetDate->copy()->subDays(2)->toDateString(), $targetDate->toDateString()])
            ->whereHasMorph('dutiable', [User::class])
            ->get();

        $sentCount = 0;
        $failed = false;

        foreach ($expiringDutiables as $dutiable) {
            /** @var User|null $user */
            $user = $dutiable->dutiable;
            /** @var Duty|null $duty */
            $duty = $dutiable->duty;

            if ($user === null || $duty === null || $this->continues($dutiable)) {
                continue;
            }

            $endDate = $dutiable->end_date->toDateString();
            try {
                $sent = RecordNotificationDelivery::execute(
                    "duty-expiry:{$dutiable->id}:{$endDate}:{$user->id}",
                    fn () => $user->notify(new DutyExpiringNotification($duty, $dutiable, self::REMINDER_DAYS)),
                );
            } catch (Throwable $exception) {
                report($exception);
                $failed = true;

                continue;
            }

            if ($sent) {
                $sentCount++;
                $this->info("Sent duty expiry reminder to {$user->email} for duty: {$duty->name}", 'v');
            }
        }

        $this->info("Sent {$sentCount} duty expiry reminder notifications.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** A re-elected holder has nothing to hand over, unless they return only after a longer break. */
    private function continues(Dutiable $term): bool
    {
        return Dutiable::query()
            ->where('duty_id', $term->duty_id)
            ->where('dutiable_type', $term->dutiable_type)
            ->where('dutiable_id', $term->dutiable_id)
            ->whereDate('start_date', '>', $term->end_date->toDateString())
            ->whereDate('start_date', '<=', $term->end_date->copy()->addDays(self::REMINDER_DAYS)->toDateString())
            ->exists();
    }
}
