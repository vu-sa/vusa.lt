/**
 * Unified i18n mock for Storybook, VitePress, and Vitest
 *
 * Uses actual generated translations from lang/*.json files.
 * Exports both plain functions (for VitePress) and fn()-wrapped versions (for Storybook).
 */

// Import actual generated translations using relative paths from this file
import phpAdminEn from '../../../lang/php_admin_en.json';
import phpAdminLt from '../../../lang/php_admin_lt.json';
import phpPublicEn from '../../../lang/php_public_en.json';
import phpPublicLt from '../../../lang/php_public_lt.json';
import { type StoryLocale, storyLocale } from './storyLocale';

// Merge translations - admin overrides base
const catalogues: Record<StoryLocale, Record<string, string>> = {
  lt: { ...phpPublicLt, ...phpAdminLt } as Record<string, string>,
  en: { ...phpPublicEn, ...phpAdminEn } as Record<string, string>,
};

/** A missing key shows as itself, as on the site, so EN gaps are visible. */
const translate = (key: string): string => catalogues[storyLocale.value][key] ?? key;

const capitalize = (text: string): string => text.charAt(0).toUpperCase() + text.slice(1);

/** As the real package does: longest name first, and `:Name` capitalises the value. */
function replaceParameters(message: string, replace: Record<string, string | number>): string {
  return Object.entries(replace ?? {})
    .sort(([a], [b]) => b.length - a.length)
    .reduce(
      (text, [name, value]) =>
        text
          .replaceAll(`:${name}`, String(value))
          .replaceAll(`:${capitalize(name)}`, capitalize(String(value))),
      message,
    );
}

/**
 * Get a translation by key with optional parameter replacement.
 * Falls back to the key itself if translation is not found.
 */
export function trans(key: string, replace: Record<string, string | number> = {}): string {
  return replaceParameters(translate(key), replace);
}

/**
 * Alias for trans() - used in some components
 */
export const wTrans = trans;

/**
 * Alias for $t() - commonly used in Vue templates
 */
export const $t = trans;

/**
 * Resolve a Laravel choice string against a count.
 *
 * Handles both the simple `singular|plural` form and the explicit-condition form
 * (`{1} stovykla|[2,9] stovyklos|[10,*] stovyklų`) that Lithuanian needs, because its
 * noun form depends on the last digits of the number rather than on one-versus-many.
 */
function resolveChoice(message: string, count: number): string {
  const segments = message.split('|');
  const plainSegments: string[] = [];

  for (const segment of segments) {
    const conditioned = segment.match(/^\s*(\{([^}]*)\}|\[([^\]]*)\])(.*)$/s);

    if (!conditioned) {
      plainSegments.push(segment);
      continue;
    }

    const [, , exact, range, text] = conditioned;

    if (exact !== undefined && Number(exact) === count) {
      return text.trim();
    }

    if (range !== undefined) {
      const [from, to] = range.split(',').map((part) => part.trim());
      const lower = Number(from);
      const upper = to === '*' ? Infinity : Number(to);

      if (count >= lower && count <= upper) {
        return text.trim();
      }
    }
  }

  if (plainSegments.length === 0) {
    return message;
  }

  if (plainSegments.length === 3) {
    const form =
      { one: 0, few: 1 }[new Intl.PluralRules(storyLocale.value).select(count) as string] ?? 2;

    return plainSegments[form]!.trim();
  }

  return (count === 1 ? plainSegments[0] : (plainSegments[1] ?? plainSegments[0])).trim();
}

/**
 * Plural translation function.
 * Supports Laravel's pipe-separated plural syntax: "one item|:count items"
 */
export function transChoice(
  key: string,
  count: number,
  replace: Record<string, string | number> = {},
): string {
  let translation = translate(key);

  // Handle pipe-separated plurals (Laravel style)
  if (translation.includes('|')) {
    translation = resolveChoice(translation, count);
  }

  // Always include count in replacements
  const allReplacements = { count, ...replace };

  return replaceParameters(translation, allReplacements);
}

/**
 * Alias for transChoice() - used in some components
 */
export const wTransChoice = transChoice;

/**
 * Alias for $tChoice() - commonly used in Vue templates
 */
export const $tChoice = transChoice;

// ============================================================================
// laravel-vue-i18n API surface
//
// `.storybook/main.ts` aliases `laravel-vue-i18n` to this file, so anything a
// component imports from that package has to exist here too. Without the alias a
// `<script setup>` binding like `import { trans as $t } from 'laravel-vue-i18n'`
// shadows the `$t` global that `preview.ts` installs, and every story renders raw
// translation keys instead of copy — which also throws off layout review, since an
// untranslated key is a long unbreakable string.
// ============================================================================

export function getActiveLanguage(): string {
  return storyLocale.value;
}

/** No-op: both catalogues are bundled, and the Language toolbar picks one. */
export function loadLanguageAsync(_lang?: string): Promise<void> {
  return Promise.resolve();
}

/** No-op, mirroring `loadLanguageAsync`. */
export function loadLanguage(_lang?: string): void {
  // Intentionally empty — translations are already resolved synchronously.
}

/** Always true: the bundled catalogue needs no loading step. */
export function isLoaded(_lang?: string): boolean {
  return true;
}

/**
 * Stand-in for the real Vue plugin. Storybook never boots `admin.ts`/`public.ts`, so
 * this exists only so an `import { i18nVue }` resolves; installing it registers the
 * same globals `preview.ts` sets up.
 */
export const i18nVue = {
  install(app: { config: { globalProperties: Record<string, unknown> } }) {
    app.config.globalProperties.$t = trans;
    app.config.globalProperties.$tChoice = transChoice;
  },
};

// Default export for convenience
export default {
  trans,
  wTrans,
  transChoice,
  wTransChoice,
  $t,
  $tChoice,
  getActiveLanguage,
  loadLanguageAsync,
  loadLanguage,
  isLoaded,
  i18nVue,
  // Export raw translations for debugging/inspection
  catalogues,
};
