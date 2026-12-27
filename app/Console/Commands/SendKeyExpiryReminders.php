<?php

namespace App\Console\Commands;

use App\Actions\Notifications\RecordNotificationDelivery;
use App\Models\User;
use App\Notifications\KeyExpiringNotification;
use App\Services\KeyExpiryService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

#[Description('Send due key expiry reminders to active super admins')]
#[Signature('notifications:key-expiry-reminders')]
class SendKeyExpiryReminders extends Command
{
    public function handle(KeyExpiryService $keyExpiry): int
    {
        $keys = $keyExpiry->keys();
        $sent = 0;
        $failed = false;

        if ($keys !== []) {
            $recipients = User::query()->superAdmins()->where('is_active', true)->get();
            $progress = $this->output->createProgressBar(count($keys));
            $progress->start();

            foreach ($keys as $key) {
                try {
                    $sent += $this->sendReminders($key, $recipients);
                } catch (Throwable $exception) {
                    report($exception);
                    $failed = true;
                }

                $progress->advance();
            }

            $progress->finish();
            $this->newLine();
        }

        $this->info("Sent {$sent} key expiry reminder notifications.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param  array{id: string, name: string, expires_on: string|null, days_left: int|null}  $key
     * @param  Collection<int, User>  $recipients
     */
    private function sendReminders(array $key, Collection $recipients): int
    {
        $date = $key['expires_on'];
        $days = $key['days_left'];

        if ($date === null || $days === null || $days < -2 || $days > KeyExpiryService::WARNING_DAYS) {
            return 0;
        }

        $milestone = match (true) {
            $days <= 0 => 0,
            $days <= 7 => 7,
            default => KeyExpiryService::WARNING_DAYS,
        };
        $id = $key['id'];

        return RecordNotificationDelivery::each($recipients->map(fn (User $user) => fn (): bool => RecordNotificationDelivery::execute(
            "key-expiry:{$id}:{$date}:{$milestone}:{$user->id}",
            fn () => $user->notify(new KeyExpiringNotification($key['name'], $date, $days, $id)),
        )));
    }
}
