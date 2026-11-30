<?php

namespace App\Services\LimeSurvey;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** LimeSurvey 7 stores and compares UTC times, without a zone. */
final class LimeSurveyTime
{
    private const string ZONE = 'UTC';

    private const string FORMAT = 'Y-m-d H:i:s';

    public static function format(?CarbonInterface $time): ?string
    {
        return $time?->copy()->setTimezone(self::ZONE)->format(self::FORMAT);
    }

    public static function parse(mixed $value): ?Carbon
    {
        return is_string($value) && $value !== ''
            ? Carbon::parse($value, self::ZONE)->setTimezone(config('app.timezone'))
            : null;
    }
}
