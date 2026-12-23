export interface TranslationModule {
  default: Record<string, string>;
}

export type TranslationLoaders = Record<string, () => Promise<TranslationModule>>;

/** Merges shared JSON and scope-specific compiled PHP catalogues passed in via literal entry globs. */
export function createTranslationResolver(
  loaders: TranslationLoaders,
  scope: string,
): (lang: string) => Promise<TranslationModule> {
  return async (lang: string) => {
    const jsonLoader = loaders[`../../lang/${lang}.json`];
    const phpLoader = loaders[`../../lang/php_${scope}_${lang}.json`];

    const [jsonModule, phpModule] = await Promise.all([
      jsonLoader ? jsonLoader() : { default: {} },
      phpLoader ? phpLoader() : { default: {} },
    ]);

    return {
      default: {
        ...jsonModule.default,
        ...phpModule.default,
      },
    };
  };
}
