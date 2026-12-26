<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Carbon;

trait NormalizesFormSchedule
{
    #[\Override]
    protected function prepareForValidation(): void
    {
        if ($this->has('closed_message') && $this->input('closed_message') === null) {
            $this->merge(['closed_message' => []]);
        }

        foreach (['publish_time', 'close_time'] as $field) {
            $value = $this->input($field);
            $timestamp = is_string($value) ? strtotime($value) : false;

            if ($timestamp !== false) {
                $this->merge([$field => Carbon::createFromTimestamp($timestamp, 'Europe/Vilnius')]);
            } elseif (is_int($value) || is_float($value)) {
                $this->merge([$field => Carbon::createFromTimestampMs($value, 'Europe/Vilnius')]);
            }
        }
    }
}
