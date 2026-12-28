export type FormLocale = 'lt' | 'en';

const LOCALES: FormLocale[] = ['lt', 'en'];

type Translation = Partial<Record<FormLocale, string | null>> | null | undefined;

const filled = (value: string | null | undefined) => (value ?? '').trim() !== '';

/** Per locale, the fields left empty while the other language has text: a gap, not an unused field. */
export function missingTranslationCounts(fields: Translation[]): Record<FormLocale, number> {
  const counts: Record<FormLocale, number> = { lt: 0, en: 0 };

  for (const field of fields) {
    for (const loc of LOCALES) {
      if (
        !filled(field?.[loc]) &&
        LOCALES.some((other) => other !== loc && filled(field?.[other]))
      ) {
        counts[loc]++;
      }
    }
  }

  return counts;
}

/** The language a failed save should show: LT when it has errors, otherwise EN when only EN does. */
export function localeOfErrors(errors: Record<string, string>): FormLocale | null {
  const keys = Object.keys(errors);

  return LOCALES.find((loc) => keys.some((key) => key.endsWith(`.${loc}`))) ?? null;
}
