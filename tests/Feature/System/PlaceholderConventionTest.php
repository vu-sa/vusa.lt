<?php

/**
 * A text field's placeholder is an example, never an instruction (.ai/rules/admin-forms.md).
 */
const PLACEHOLDER_INSTRUCTION = '/^(Įvesk|Įveskite|Įrašy|Aprašy|Rašyk|Nurodyk|Pakartok|Enter|Type|Write|Describe|Repeat)/u';

/**
 * @return array<string, array{string, bool}> location => [text or translation key, whether it is a key]
 */
function textFieldPlaceholders(): array
{
    $found = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('js')));

    foreach ($files as $file) {
        if ($file->getExtension() !== 'vue') {
            continue;
        }

        $source = file_get_contents($file->getPathname());
        preg_match_all('/<(?:Input|input|Textarea|textarea|OrderedListInput)\s(?:[^>"]|"[^"]*")*>/', $source, $tags, PREG_OFFSET_CAPTURE);

        foreach ($tags[0] as [$tag, $offset]) {
            $location = str_replace(resource_path('js').'/', '', $file->getPathname()).':'.(substr_count($source, "\n", 0, $offset) + 1);

            if (preg_match('/\s:placeholder="\$t\(\'([^\']+)\'\)"/', $tag, $match)) {
                $found[$location] = [$match[1], true];
            } elseif (preg_match('/\splaceholder="([^"]+)"/', $tag, $match)) {
                $found[$location] = [$match[1], false];
            }
        }
    }

    return $found;
}

test('text field placeholders are examples, not instructions or raw keys', function () {
    $placeholders = textFieldPlaceholders();
    $problems = [];

    foreach ($placeholders as $location => [$text, $isKey]) {
        foreach ($isKey ? ['lt', 'en'] : ['lt'] as $locale) {
            $shown = $isKey ? trans($text, [], $locale) : $text;

            if (preg_match(PLACEHOLDER_INSTRUCTION, $shown) || ($isKey && $shown === $text && preg_match('/^[a-z_]+(\.[a-z_]+)+$/', $text))) {
                $problems[] = "{$location} [{$locale}] {$shown}";
            }
        }
    }

    expect($placeholders)->not->toBeEmpty()
        ->and($problems)->toBe([]);
});
