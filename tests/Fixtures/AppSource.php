<?php

namespace Tests\Fixtures;

use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;

final class AppSource
{
    /**
     * @param  list<string>  $exemptions
     * @return list<string>
     */
    public static function matches(string $pattern, array $exemptions = []): array
    {
        $offenders = [];

        foreach (Finder::create()->files()->in(app_path())->name('*.php') as $file) {
            $relative = Str::after($file->getPathname(), base_path().'/');

            if (in_array($relative, $exemptions, true)) {
                continue;
            }

            preg_match_all($pattern, php_strip_whitespace($file->getPathname()), $matches);

            foreach (array_unique($matches[0]) as $match) {
                $offenders[] = "{$relative} uses {$match}";
            }
        }

        sort($offenders);

        return $offenders;
    }
}
