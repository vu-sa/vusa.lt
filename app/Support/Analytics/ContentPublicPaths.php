<?php

namespace App\Support\Analytics;

use App\Models\Calendar;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use App\Support\LocalizedRouteSlugs;

/**
 * Maps content records to the public URLs Umami records, and recorded paths back to records.
 *
 * Public URLs always carry the language prefix (a request without one redirects to it), so only
 * prefixed paths are ever tracked.
 */
class ContentPublicPaths
{
    public const array TYPES = ['news', 'page', 'calendar'];

    /**
     * @return array{hostname: string, paths: list<string>}|null
     */
    public static function for(News|Page|Calendar $model): ?array
    {
        $urls = match (true) {
            $model instanceof News => [$model->publicUrl()],
            $model instanceof Calendar => [$model->publicUrl('lt'), $model->publicUrl('en')],
            $model instanceof Page => [self::pageUrl($model)],
        };

        $hostname = null;
        $paths = [];

        foreach (array_filter($urls) as $url) {
            $hostname ??= parse_url($url, PHP_URL_HOST);
            $paths[] = parse_url($url, PHP_URL_PATH) ?: '/';
        }

        if (! is_string($hostname) || $paths === []) {
            return null;
        }

        return ['hostname' => $hostname, 'paths' => array_values(array_unique($paths))];
    }

    /**
     * The record a tracked path on this tenant's site belongs to, or null for any other page.
     */
    public static function recordFor(Tenant $tenant, string $path): News|Page|Calendar|null
    {
        $segments = array_values(array_filter(explode('/', $path), fn (string $segment): bool => $segment !== ''));
        $lang = $segments[0] ?? null;

        if (! in_array($lang, ['lt', 'en'], true)) {
            return null;
        }

        if (count($segments) === 3 && in_array($segments[1], ['naujiena', 'news'], true)) {
            return News::query()->where('tenant_id', $tenant->id)->where('permalink', $segments[2])->first();
        }

        if (count($segments) === 4 && ctype_digit($segments[2])) {
            $event = self::calendarFor($tenant, $lang, $segments[1], $segments[3]);

            if ($event !== null) {
                return $event;
            }
        }

        // Page permalinks may themselves contain slashes (`apie-mus/kontaktai`).
        if (count($segments) < 2) {
            return null;
        }

        return Page::query()
            ->where('tenant_id', $tenant->id)
            ->where('lang', $lang)
            ->where('permalink', implode('/', array_slice($segments, 1)))
            ->first();
    }

    private static function calendarFor(Tenant $tenant, string $lang, string $calendarSegment, string $permalink): ?Calendar
    {
        // Events are served on www only, so another tenant's site never has event paths.
        if ($tenant->id !== Tenant::main()?->id || ! in_array($calendarSegment, LocalizedRouteSlugs::accepted('calendarString'), true)) {
            return null;
        }

        return Calendar::query()->where("permalink->{$lang}", $permalink)->first();
    }

    private static function pageUrl(Page $page): ?string
    {
        if (blank($page->permalink) || $page->tenant === null) {
            return null;
        }

        return sprintf('https://%s/%s/%s', $page->tenant->publicHostname(), $page->lang, $page->permalink);
    }
}
