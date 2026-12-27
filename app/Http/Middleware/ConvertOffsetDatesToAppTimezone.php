<?php

namespace App\Http\Middleware;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/** Eloquent stores the digits of a parsed date and drops its offset, so `15:00Z` would be saved as 15:00 in Vilnius. */
class ConvertOffsetDatesToAppTimezone extends TransformsRequest
{
    private const string OFFSET_DATE_TIME = '/^(\d{4})-(\d{2})-(\d{2})T\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?(?:Z|[+-]\d{2}:?\d{2})$/D';

    /** Editor recovery drafts are kept as sent, so a restored copy still equals the original. */
    #[\Override]
    public function handle($request, Closure $next): mixed
    {
        return $request->is('api/v1/admin/content-editor/*/drafts/*') ? $next($request) : parent::handle($request, $next);
    }

    /**
     * @param  string  $key
     * @param  mixed  $value
     */
    #[\Override]
    protected function transform($key, $value): mixed
    {
        if (! is_string($value) || preg_match(self::OFFSET_DATE_TIME, $value, $parts) !== 1) {
            return $value;
        }

        // An impossible date stays as sent, for the `date` rule to refuse.
        if (! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) || strtotime($value) === false) {
            return $value;
        }

        return CarbonImmutable::parse($value)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }
}
