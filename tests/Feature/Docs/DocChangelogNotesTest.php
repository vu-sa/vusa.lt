<?php

use Illuminate\Support\Facades\File;

/** Notes disappear after 60 days, so a rule written only in one would vanish with it. */
it('keeps update notes too short to hold a rule', function (): void {
    $problems = [];

    foreach (File::allFiles(base_path('docs')) as $file) {
        if ($file->getExtension() !== 'md' || preg_match('#^(maintainers|\.vitepress|public|pdf)/#', $file->getRelativePathname())) {
            continue;
        }

        preg_match_all('#<ChangelogNote\b[^>]*title="([^"]*)"[^>]*>(.*?)</ChangelogNote>#s', $file->getContents(), $notes, PREG_SET_ORDER);

        foreach ($notes as [, $title, $body]) {
            $words = count(preg_split('/\s+/u', trim($body)));

            if ($words > 40) {
                $problems[] = "docs/{$file->getRelativePathname()}: „{$title}“ ({$words})";
            }
        }
    }

    expect($problems)->toBe([], 'Move the rules into the text; a note only says what is new, in 40 words at most');
});
