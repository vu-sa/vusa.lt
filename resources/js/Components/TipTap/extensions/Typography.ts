import { Extension, textInputRule } from '@tiptap/core';

const QUOTES: Record<string, [string, string]> = { lt: ['„', '“'], en: ['“', '”'] };

/** Turns typed `"` into the language's own quotes and ` -- ` into a dash. Undo brings the typed text back. */
export const Typography = Extension.create<{ lang: () => string }>({
  name: 'typographyRules',
  addOptions() {
    return { lang: () => 'lt' };
  },
  addInputRules() {
    const [open, close] = QUOTES[this.options.lang()] ?? QUOTES.lt!;

    return [
      textInputRule({ find: /(?:^|[\s([{])(")$/, replace: open }),
      textInputRule({ find: /"$/, replace: close }),
      textInputRule({ find: /\s(--)\s$/, replace: '–' }),
    ];
  },
});
