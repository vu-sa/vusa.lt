<?php

namespace App\Actions\Calendar;

use App\Models\Calendar;
use App\Services\PublicUrlService;
use App\Support\LocalizedRouteSlugs;
use Illuminate\Support\Str;

/** A calendar permalink is unique per locale and event year, including trashed events and retired addresses. */
class ResolveCalendarPermalink
{
    private const int MAX_LENGTH = 255;

    public function __construct(private readonly PublicUrlService $publicUrls) {}

    /** The given permalink, with `-2`, `-3`, … appended when it is taken. */
    public function execute(string $permalink, string $locale, string $year): string
    {
        $permalink = Str::substr($permalink, 0, self::MAX_LENGTH);
        $candidate = $permalink;
        $suffix = 2;

        while (! $this->isAvailable($candidate, $locale, $year)) {
            $ending = '-'.$suffix++;
            $candidate = Str::substr($permalink, 0, self::MAX_LENGTH - strlen($ending)).$ending;
        }

        return $candidate;
    }

    public function fromTitle(string $title): string
    {
        $slug = Str::substr(Str::slug($title), 0, self::MAX_LENGTH);

        return $slug !== '' ? $slug : 'event';
    }

    /** The next permalink in the original's series: a copy of `renginys-2` is `renginys-3`, not `renginys-2-2`. */
    public function forCopy(Calendar $original, string $locale): string
    {
        $permalink = (string) $original->getTranslation('permalink', $locale, false);
        $title = (string) $original->getTranslation('title', $locale, false);
        $year = $original->date->format('Y');

        if (blank($permalink)) {
            return blank($title) ? '' : $this->execute($this->fromTitle($title), $locale, $year);
        }

        // Only a suffix this series produced is dropped; `konferencija-2026` stands on its own.
        if (preg_match('/^(.+)-\d+$/', $permalink, $matches) === 1 && ! $this->isAvailable($matches[1], $locale, $year)) {
            $permalink = $matches[1];
        }

        return $this->execute($permalink, $locale, $year);
    }

    public function isAvailable(string $permalink, string $locale, string $year, ?Calendar $except = null): bool
    {
        $taken = Calendar::withTrashed()
            ->whereYear('date', $year)
            ->where("permalink->{$locale}", $permalink)
            ->when($except, fn ($query) => $query->whereKeyNot($except))
            ->exists();

        if ($taken) {
            return false;
        }

        $url = LocalizedRouteSlugs::route('calendar.show', ['year' => $year, 'permalink' => $permalink], $locale);

        return ! $this->publicUrls->isRetiredByAnother($url, (new Calendar)->getMorphClass(), $except?->id);
    }
}
