<?php

use Illuminate\Support\Arr;

/**
 * Translation Integrity Tests
 *
 * Two classes of i18n bug are invisible until a user hits them, because Laravel's fallback for a
 * missing translation is to render the key itself:
 *
 *  1. A controller references a short key that was never added to the lang files, so admins see
 *     the literal string "messages.meeting.updated".
 *  2. The lt/en pairs drift apart, so whichever locale is missing the key renders the raw key
 *     instead of a sentence.
 *
 * Both were present in the codebase. These tests walk the real lang files rather than a hand-kept
 * list, so a newly added key is covered the moment it exists.
 *
 * @see lang/readme.md — directory layout and the admin/public/shared split
 */

/**
 * Short keys built at runtime from a variable suffix, so the literal prefix in the source can
 * never resolve on its own. Each one has to be justified in review.
 */
const DYNAMIC_TRANSLATION_KEY_PREFIXES = [
    // App\Services\Appearance\HeroPhotos — the photo's key is appended at call time.
    'appearance.photos.',
    // App\Notifications\BaseNotification::contextRows() — the row key is appended at call time;
    // NotificationContractTest asserts every act-tier label resolves.
    'notifications.context.',
    // App\Notifications\SeasonGreetingNotification::text() — the paragraph's key is appended at call time.
    'season.greeting_email.',
];

/**
 * Directories holding the `lt`/`en` pairs of PHP short-key files.
 */
const LANG_AREAS = ['admin', 'shared', 'public'];

/**
 * Every short key referenced through __(), trans() or trans_choice() in app/.
 *
 * @return array<int, string>
 */
function referencedTranslationKeys(): array
{
    $keys = [];

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path()));

    foreach ($files as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        preg_match_all(
            "/(?:__|trans|trans_choice)\(\s*'([a-z][a-zA-Z0-9_]*\.[a-zA-Z0-9_.]+)'/",
            (string) file_get_contents($file->getPathname()),
            $matches
        );

        foreach ($matches[1] as $key) {
            $keys[] = $key;
        }
    }

    return array_values(array_unique($keys));
}

/**
 * Flatten a nested lang array into dot-notation keys.
 *
 * @param  array<mixed>  $lines
 * @return array<int, string>
 */
function flattenLangKeys(array $lines, string $prefix = ''): array
{
    $flat = [];

    foreach ($lines as $key => $value) {
        $dotted = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

        if (is_array($value)) {
            $flat = array_merge($flat, flattenLangKeys($value, $dotted));

            continue;
        }

        $flat[] = $dotted;
    }

    return $flat;
}

/**
 * Whether a dot-notation short key resolves in any lang area for the given locale.
 */
function translationKeyResolves(string $key, string $locale): bool
{
    $segments = explode('.', $key);
    $file = array_shift($segments);

    foreach (LANG_AREAS as $area) {
        $path = lang_path("{$area}/{$locale}/{$file}.php");

        if (! file_exists($path)) {
            continue;
        }

        $cursor = require $path;

        foreach ($segments as $segment) {
            if (! is_array($cursor) || ! array_key_exists($segment, $cursor)) {
                continue 2;
            }

            $cursor = $cursor[$segment];
        }

        return true;
    }

    return false;
}

test('every translation key referenced in app/ resolves in both locales', function (string $locale): void {
    $unresolved = collect(referencedTranslationKeys())
        ->reject(fn (string $key) => collect(DYNAMIC_TRANSLATION_KEY_PREFIXES)
            ->contains(fn (string $prefix) => str_starts_with($key, $prefix)))
        ->reject(fn (string $key) => translationKeyResolves($key, $locale))
        ->values()
        ->all();

    expect($unresolved)->toBeEmpty();
})->with(['lt', 'en']);

test('lt and en short-key files hold the same keys', function (): void {
    $drift = [];

    foreach (LANG_AREAS as $area) {
        foreach (glob(lang_path("{$area}/lt/*.php")) ?: [] as $ltPath) {
            $enPath = str_replace("/{$area}/lt/", "/{$area}/en/", $ltPath);
            $name = "{$area}/".basename($ltPath);

            if (! file_exists($enPath)) {
                $drift[] = "{$name}: missing the en counterpart";

                continue;
            }

            $ltLines = require $ltPath;
            $enLines = require $enPath;

            // A lang file that returns nothing makes every key in it silently unresolvable.
            if (! is_array($ltLines) || ! is_array($enLines)) {
                $drift[] = "{$name}: does not return an array";

                continue;
            }

            $ltKeys = flattenLangKeys($ltLines);
            $enKeys = flattenLangKeys($enLines);

            foreach (array_diff($ltKeys, $enKeys) as $key) {
                // A Lithuanian case form; the English noun has none.
                if (preg_match('/^\w+\.accusative$/', $key) && $name === 'admin/entities.php') {
                    continue;
                }

                $drift[] = "{$name}: '{$key}' missing in en";
            }

            foreach (array_diff($enKeys, $ltKeys) as $key) {
                $drift[] = "{$name}: '{$key}' missing in lt";
            }
        }
    }

    expect($drift)->toBeEmpty();
});

test('lithuanian validation messages are actually translated', function (): void {
    $lt = require lang_path('shared/lt/validation.php');
    $en = require lang_path('shared/en/validation.php');

    // The `custom` block is placeholder scaffolding shipped by Laravel in both locales, and
    // `attributes` is intentionally locale-specific rather than a rule message.
    unset($lt['custom'], $lt['attributes'], $en['custom'], $en['attributes']);

    $ltFlat = flattenLangKeys($lt);

    $untranslated = collect($ltFlat)
        ->filter(function (string $key) use ($lt, $en): bool {
            $ltValue = data_get($lt, $key);
            $enValue = data_get($en, $key);

            return is_string($ltValue) && $ltValue === $enValue;
        })
        ->values()
        ->all();

    expect($untranslated)->toBeEmpty();
});

test('every shell.workspaces translation key referenced in resources/js/ resolves in both locales', function (string $locale): void {
    $keys = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('js')));

    foreach ($files as $file) {
        if (! $file->isFile() || ! in_array($file->getExtension(), ['vue', 'ts', 'tsx'], true)) {
            continue;
        }

        if (str_contains($file->getPathname(), '/__tests__/')) {
            continue;
        }

        preg_match_all(
            "/['\"](shell\.workspaces\.[a-z_]+\.(?:title|description))['\"]/",
            (string) file_get_contents($file->getPathname()),
            $matches
        );

        foreach ($matches[1] as $key) {
            $keys[] = $key;
        }
    }

    $unresolved = collect(array_unique($keys))
        ->reject(fn (string $key): bool => translationKeyResolves($key, $locale))
        ->values()
        ->all();

    expect($unresolved)->toBeEmpty();
})->with(['lt', 'en']);

// The editor loads only the admin bundle, so a key present just in lang/public still renders raw there.
test('every rich-content translation key referenced in resources/js/ exists in the admin bundle', function (string $locale): void {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('js')));
    $keys = [];

    foreach ($files as $file) {
        if (! in_array($file->getExtension(), ['vue', 'ts'], true) || str_contains($file->getPathname(), '/__tests__/')) {
            continue;
        }

        preg_match_all("/['\"]rich-content\.([a-z0-9_-]+)['\"]/", (string) file_get_contents($file->getPathname()), $matches);
        array_push($keys, ...$matches[1]);
    }

    $lines = [...require lang_path("admin/{$locale}/rich-content.php"), ...require lang_path("shared/{$locale}/rich-content.php")];

    expect($keys)->not->toBeEmpty()
        ->and(array_values(array_diff(array_unique($keys), array_keys($lines))))->toBeEmpty();
})->with(['lt', 'en']);

// A text key shows as itself when untranslated: Lithuanian text needs an English entry, English text a Lithuanian one.
test('every text key used in resources/js/ has a translation', function (): void {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('js')));
    $translated = [];
    foreach (LANG_AREAS as $area) {
        foreach (['lt', 'en'] as $locale) {
            $translated += json_decode((string) file_get_contents(lang_path("{$area}/{$locale}.json")), true, flags: JSON_THROW_ON_ERROR);
        }
    }
    $missing = [];

    foreach ($files as $file) {
        if (! in_array($file->getExtension(), ['vue', 'ts'], true)
            || preg_match('#/(__tests__|mocks|tests)/|\.(test|stories)\.ts$#', $file->getPathname())) {
            continue;
        }

        preg_match_all(
            '/(?<![\w.$])(?:\$t|\$tChoice|trans|transChoice|wTrans|wTransChoice|trans_choice)\(\s*(["\'])((?:\\\\.|(?!\1)[^\\\\])+)\1/su',
            (string) file_get_contents($file->getPathname()),
            $matches
        );

        foreach ($matches[2] as $key) {
            $key = html_entity_decode(stripslashes($key));

            // Dotted short keys live in the PHP files, which the tests above cover.
            if (preg_match('/\p{L}/u', $key) && ! preg_match('/^[a-z_-]+(\.[\w-]+)+$/i', $key) && ! isset($translated[$key])) {
                $missing[$key] = $file->getFilename();
            }
        }
    }

    expect($missing)->toBeEmpty();
});

/** Legacy sentence keys per area, lt + en together. Lower a number when keys move to short ones; never raise it. */
const SENTENCE_KEY_CEILINGS = ['admin' => 1387, 'public' => 80, 'shared' => 334];

test('sentence keys only decrease', function (string $area, int $ceiling): void {
    $keys = [];

    foreach (['lt', 'en'] as $locale) {
        $keys += json_decode((string) file_get_contents(lang_path("{$area}/{$locale}.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    expect(count($keys))->toBeLessThanOrEqual($ceiling, "Give new {$area} texts a short key in lang/{$area}/{lt,en}/*.php (.ai/rules/lang.md).")
        ->toBeGreaterThan($ceiling - 25, "Lower the {$area} ceiling to ".count($keys).'.');
})->with(fn (): array => array_map(fn (string $area): array => [$area, SENTENCE_KEY_CEILINGS[$area]], LANG_AREAS));

/** Retired English words (.ai/rules/lang-glossary.md). "unit" is retired only in the admin, except in "unit coordinator". */
const RETIRED_ENGLISH = '/\\b(curators?|e-mails?|log(ged|ging)? ?(in|out)|logins?|divisions?|duty terms?|(this|last|current|whole|previous|your) terms?|Mano VU SA|colors?|centers?|centered|organiz\\w+|programs?|favorable)\\b/i';

/** Keys whose text really means the word: counted items, SharePoint's own column. */
const RETIRED_ENGLISH_EXCEPTIONS = [
    'reservations.discrepancy.available_from_ended_reservations',
    'messages.document.picked_no_institution',
];

test('english texts avoid retired words', function (string $area): void {
    $texts = json_decode((string) file_get_contents(lang_path("{$area}/en.json")), true, flags: JSON_THROW_ON_ERROR);

    foreach (glob(lang_path("{$area}/en/*.php")) ?: [] as $file) {
        $texts += Arr::dot([basename($file, '.php') => require $file]);
    }

    $retired = [];

    foreach (array_diff_key($texts, array_flip(RETIRED_ENGLISH_EXCEPTIONS)) as $key => $text) {
        $words = preg_replace('/:\w+/', '', (string) $text);

        if (preg_match(RETIRED_ENGLISH, $words, $match) || ($area === 'admin' && preg_match('/\b(units?(?! coordinator)|padalin\w+)\b/i', $words, $match))) {
            $retired[] = "{$area} {$key}: \"{$match[0]}\" in \"{$text}\"";
        }
    }

    expect($retired)->toBeEmpty(implode("\n", $retired));
})->with(LANG_AREAS);

/**
 * Every text of a locale as area.key => text. A sentence key without an entry is its own text.
 *
 * @return array<string, string>
 */
function allTexts(string $locale): array
{
    $texts = [];

    foreach (LANG_AREAS as $area) {
        $sentences = [];

        foreach (['lt', 'en'] as $source) {
            foreach (json_decode((string) file_get_contents(lang_path("{$area}/{$source}.json")), true, flags: JSON_THROW_ON_ERROR) as $key => $text) {
                $sentences[$key] = $source === $locale ? $text : ($sentences[$key] ?? $key);
            }
        }

        foreach ($sentences as $key => $text) {
            $texts["{$area} \"{$key}\""] = $text;
        }

        foreach (glob(lang_path("{$area}/{$locale}/*.php")) ?: [] as $file) {
            foreach (Arr::dot([basename($file, '.php') => require $file]) as $key => $text) {
                if (is_string($text)) {
                    $texts["{$area} {$key}"] = $text;
                }
            }
        }
    }

    return $texts;
}

/** Keys whose text a template could produce, kept apart for the reason beside them. */
const TEMPLATE_TEXT_EXCEPTIONS = [
    // Menus translate the key the navigation catalog sends with each action.
    '/^admin shell\\.actions\\.new_\\w+\\.title$/',
    '/^admin action_window\\.flows\\.new_meeting$/',
    // "Everyone", said of access; not a list of member records.
    '/^admin (access\\.baseline\\.locked|responsibilities\\.matrix\\.everyone)$/',
    // The name of a notification type and of a tour step.
    '/^admin notifications\\.types\\.support_request_created\\.label$/',
    '/^admin tutorials\\.(atstovavimas_overview\\.create_meeting|admin_home\\.all_sections)\\.title$/',
    // "Skyriai" of the menu, not of the wiki.
    '/^admin shell\\.chrome\\.(all|no)_sections$/',
];

test('no text repeats what entityText() or deleteDialog() already says', function (): void {
    $templates = require lang_path('admin/lt/entity_actions.php');
    $plain = fn (string $text): string => mb_strtolower(rtrim(trim($text), '.…?'));
    $shared = [];

    foreach (require lang_path('admin/lt/entities.php') as $entity => $forms) {
        if (! is_array($forms) || ! isset($forms['accusative'])) {
            continue;
        }

        [$one, $plural, $many] = explode('|', $forms['model']);
        $replace = [':one' => $one, ':plural' => $plural, ':many' => $many, ':Many' => $many, ':object' => $forms['accusative']];

        foreach ($templates as $action => $template) {
            $text = is_array($template) ? $template[$forms['gender']] : $template;
            $shared[$plain(strtr($text, $replace))] = "entityText('{$action}', '{$entity}')";
        }

        $shared[$plain("Ištrinti {$forms['accusative']} visam laikui")] = "deleteDialog(name, { entity: '{$entity}', forever: true })";
    }

    $repeated = [];

    foreach (allTexts('lt') as $key => $text) {
        // entityText() exists only in the admin.
        if (! str_starts_with($key, 'admin ') || Arr::first(TEMPLATE_TEXT_EXCEPTIONS, fn (string $pattern): bool => (bool) preg_match($pattern, $key))) {
            continue;
        }

        if (isset($shared[$plain($text)])) {
            $repeated[] = "{$key} says \"{$text}\": use {$shared[$plain($text)]}";
        }
    }

    expect($repeated)->toBeEmpty(implode("\n", $repeated));
});

test('entityText() and deleteDialog() name entities that have every noun form', function (): void {
    $entities = require lang_path('admin/lt/entities.php');
    $unknown = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('js'))) as $file) {
        if (! in_array($file->getExtension(), ['vue', 'ts'], true) || str_contains($file->getPathname(), '/__tests__/')) {
            continue;
        }

        $source = (string) file_get_contents($file->getPathname());
        preg_match_all("/entityText\([^()]*?,\s*'(\w+)'\)/", $source, $texts);
        preg_match_all("/deleteDialog\([^{}]*\{[^{}]*?entity: '(\w+)'/", $source, $dialogs);

        foreach ([...$texts[1], ...$dialogs[1]] as $entity) {
            if (! isset($entities[$entity]['model'], $entities[$entity]['accusative'], $entities[$entity]['gender'])) {
                $unknown[] = "{$file->getFilename()}: {$entity}";
            }
        }
    }

    expect($unknown)->toBeEmpty(implode("\n", $unknown));
});

/** Short keys that repeat both texts of another key. Lower it when they merge; never raise it. */
const DUPLICATE_TEXT_CEILING = 594;

test('texts repeated under two short keys only decrease', function (): void {
    $english = allTexts('en');
    $keys = [];

    foreach (allTexts('lt') as $key => $text) {
        if (! str_contains($key, '"') && ! str_ends_with($key, '.gender') && isset($english[$key]) && trim($text) !== '') {
            $keys["{$text} | {$english[$key]}"][] = $key;
        }
    }

    $count = array_sum(array_map(fn (array $same): int => count($same) - 1, $keys));

    expect($count)->toBeLessThanOrEqual(DUPLICATE_TEXT_CEILING, 'A new key repeats an existing text: search lang/ for it and reuse that key (.ai/rules/lang.md).')
        ->toBeGreaterThan(DUPLICATE_TEXT_CEILING - 25, "Lower the ceiling to {$count}.");
});

/** Retired Lithuanian words: šiukšlinė is šiukšliadėžė, negrįžtamai is visam laikui. */
test('lithuanian texts avoid retired words', function (): void {
    $retired = array_filter(allTexts('lt'), fn (string $text): bool => (bool) preg_match('/šiukšlin|negrįžtamai/iu', $text));

    expect($retired)->toBeEmpty(implode("\n", array_keys($retired)));
});
