<?php

namespace App\Support;

use App\Helpers\AddressivizeHelper;
use Illuminate\Support\Str;

class MailGreeting
{
    public static function forName(?string $name, ?string $locale = null): string
    {
        $firstName = Str::of($name ?? '')->squish()->before(' ')->toString();

        return $firstName === ''
            ? __('mail.greeting_generic', [], $locale)
            : __('mail.greeting', ['name' => AddressivizeHelper::addressivize($firstName, $locale)], $locale);
    }
}
