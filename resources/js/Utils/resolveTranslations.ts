export interface TranslationModule {
  default: Record<string, string>;
}

export type TranslationLoaders = Record<string, () => Promise<TranslationModule>>;

/** Loads the catalogue `vite-plugins/i18n-split.ts` generates for one scope, passed in via a literal entry glob. */
export function createTranslationResolver(
  loaders: TranslationLoaders,
  scope: string,
): (lang: string) => Promise<TranslationModule> {
  return async (lang: string) => {
    const load = loaders[`../../lang/php_${scope}_${lang}.json`];

    return load ? load() : { default: {} };
  };
}
