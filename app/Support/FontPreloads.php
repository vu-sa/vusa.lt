<?php

namespace App\Support;

use Illuminate\Foundation\Vite;
use Illuminate\Foundation\ViteException;
use Illuminate\Support\HtmlString;

/**
 * Preloads for the upright font files: Lithuanian text always needs both, and otherwise the
 * browser finds them only after app.css, so the text would visibly change font.
 */
final class FontPreloads
{
    private const string FILES = 'node_modules/@fontsource-variable/atkinson-hyperlegible-next/files/atkinson-hyperlegible-next-';

    public static function render(): HtmlString
    {
        try {
            $links = collect(['latin', 'latin-ext'])
                ->map(fn (string $subset): string => app(Vite::class)->asset(self::FILES.$subset.'-wght-normal.woff2'))
                ->map(fn (string $href): string => '<link rel="preload" href="'.e($href).'" as="font" type="font/woff2" crossorigin>');
        } catch (ViteException) {
            // A head optimisation must never fail the page; app.css still loads the font.
            return new HtmlString('');
        }

        return new HtmlString($links->implode(''));
    }
}
