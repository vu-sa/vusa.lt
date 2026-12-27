<?php

namespace App\Actions\Notifications;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * The address is whatever a visitor typed, so one inbox gets only a few confirmations a day.
 * The registration and the staff notifications are unaffected.
 */
class SendRegistrationConfirmation
{
    public const int MAX_PER_DAY = 3;

    public static function execute(string $deliveryKey, string $email, Mailable $mail): bool
    {
        $email = trim($email);

        return RecordNotificationDelivery::execute("{$deliveryKey}:confirmation", function () use ($deliveryKey, $email, $mail): void {
            $limit = 'registration-confirmation:'.hash('sha256', Str::lower($email));

            // Counted before sending, so two workers cannot both take the last one.
            if (RateLimiter::increment($limit, 86400) > self::MAX_PER_DAY) {
                Log::notice('Registration confirmation skipped, the address reached its daily limit', ['delivery_key' => $deliveryKey]);

                return;
            }

            try {
                Mail::to($email)->send($mail);
            } catch (Throwable $exception) {
                RateLimiter::decrement($limit, 86400);

                throw $exception;
            }
        });
    }
}
