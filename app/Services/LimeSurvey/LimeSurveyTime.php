<?php

namespace App\Services\LimeSurvey;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** LimeSurvey stores local times without a zone, so they are read and written in the server's. */
final class LimeSurveyTime
{
    private const string FORMAT = 'Y-m-d H:i:s';

    public static function format(?CarbonInterface $time): ?string
    {
        return $time?->copy()->setTimezone(self::zone())->format(self::FORMAT);
    }

    public static function parse(mixed $value): ?Carbon
    {
        return is_string($value) && $value !== ''
            ? Carbon::parse($value, self::zone())->setTimezone(config('app.timezone'))
            : null;
    }

    private static function zone(): string
    {
        return (string) config('services.limesurvey.timezone', 'Europe/Vilnius');
    }
}
