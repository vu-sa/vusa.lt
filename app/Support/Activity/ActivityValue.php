<?php

namespace App\Support\Activity;

use App\Support\ActivityFields;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/** Turns a logged raw value into the text a reader sees. */
final class ActivityValue
{
    /**
     * @param  array<class-string, array<int|string, string>>  $resolved
     */
    public static function display(string $ownerClass, string $key, string $type, mixed $raw, array $resolved): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        return match ($type) {
            'relation' => self::relationDisplay($ownerClass, $key, $raw, $resolved),
            'boolean' => self::booleanDisplay($raw),
            'enum' => self::enumDisplay($ownerClass, $key, $raw),
            'date' => self::dateDisplay($raw, 'Y-m-d'),
            'datetime' => self::dateDisplay($raw, 'Y-m-d H:i'),
            'diff' => self::diffDisplay($ownerClass, $key, $raw),
            'rich' => null,
            default => self::textDisplay($raw),
        };
    }

    /**
     * The diff-able display value for a 'diff' field -- the full plain-text
     * projection (not textDisplay()'s 120-char truncation, which is exactly
     * what made the original change invisible). By the time this runs,
     * ActivityChangeFormatter::buildChange() has already degraded genuinely oversized or
     * formatting-only-changed fields to 'rich', so this only ever produces
     * something actually worth diffing client-side.
     */
    private static function diffDisplay(string $ownerClass, string $key, mixed $raw): ?string
    {
        return self::diffPlainText($ownerClass, $key, $raw);
    }

    /**
     * Plain-text projection of a 'diff' field's raw value -- used both here
     * and by ActivityChangeFormatter::buildChange()'s degrade check. HTML-sourced fields
     * (App\Support\ActivityFields::DIFF_HTML_SOURCED) go through a
     * block-tag-to-space + strip_tags + entity-decode pipeline first, in
     * that order: decoding before stripping the tags that produced the
     * entities in the first place would do nothing, and squishing before
     * decoding would leave literal "&nbsp;" runs uncollapsed.
     * ContentPart::content_summary is already plain text (see
     * ContentPart::getContentSummaryAttribute()) and skips straight to
     * squish() -- running entity-decoding over it would silently rewrite a
     * literal "&amp;" an author typed.
     */
    public static function diffPlainText(string $ownerClass, string $key, mixed $raw): ?string
    {
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $text = $raw;

        if (in_array($key, ActivityFields::DIFF_HTML_SOURCED[$ownerClass] ?? [], true)) {
            // Block-level tags become a space before strip_tags(), otherwise
            // adjacent blocks run together, e.g. "<p>beta</p><li>one</li>"
            // would strip to "betaone" instead of "beta one".
            $withBreaks = preg_replace(
                '#</(p|li|h[1-6]|td|th|tr|blockquote|div|table)>|<br\s*/?>|<hr\s*/?>#i',
                ' ',
                $text
            );
            $text = strip_tags(is_string($withBreaks) ? $withBreaks : $text);
            $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $text = Str::squish($text);

        return $text === '' ? null : $text;
    }

    /**
     * @param  array<class-string, array<int|string, string>>  $resolved
     */
    private static function relationDisplay(string $ownerClass, string $key, mixed $raw, array $resolved): ?string
    {
        $relation = ActivityField::relation($ownerClass, $key);

        if ($relation === null) {
            return self::textDisplay($raw);
        }

        [$targetClass] = $relation;

        return $resolved[$targetClass][$raw] ?? self::textDisplay($raw);
    }

    private static function booleanDisplay(mixed $raw): string
    {
        $truthy = is_bool($raw) ? $raw : in_array($raw, [1, '1', 'true'], true);

        return $truthy ? __('common.yes') : __('common.no');
    }

    private static function enumDisplay(string $ownerClass, string $key, mixed $raw): ?string
    {
        if (is_array($raw)) {
            return collect($raw)->map(fn (mixed $item): ?string => self::enumDisplay($ownerClass, $key, $item))->filter()->implode(', ') ?: null;
        }

        if (! is_scalar($raw)) {
            return null;
        }

        $value = (string) $raw;
        $alias = ActivityField::entityKey($ownerClass);

        if ($alias !== null) {
            $optionKey = "entities.{$alias}.{$key}_options.{$value}";

            if (Lang::has($optionKey)) {
                return __($optionKey);
            }
        }

        return Str::headline($value);
    }

    private static function dateDisplay(mixed $raw, string $format): ?string
    {
        if (! is_string($raw) && ! $raw instanceof Carbon) {
            return null;
        }

        try {
            return Carbon::parse($raw)->locale(app()->getLocale())->translatedFormat($format);
        } catch (\Throwable) {
            return self::textDisplay($raw);
        }
    }

    private static function textDisplay(mixed $raw): ?string
    {
        if (is_array($raw)) {
            $raw = json_encode($raw);
        }

        if (! is_scalar($raw)) {
            return null;
        }

        $text = trim((string) $raw);

        if ($text === '') {
            return null;
        }

        return Str::limit($text, 120);
    }

    /**
     * @return array<string, string>|null
     */
    public static function localeMap(mixed $raw): ?array
    {
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded) || array_is_list($decoded)) {
            return null;
        }

        foreach ($decoded as $value) {
            if (! is_string($value) && $value !== null) {
                return null;
            }
        }

        return $decoded;
    }
}
