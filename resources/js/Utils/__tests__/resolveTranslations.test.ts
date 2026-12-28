import { describe, expect, it, vi } from 'vite-plus/test';

import { createTranslationResolver } from '../resolveTranslations';

describe('createTranslationResolver', () => {
  it('loads only the catalogue of its own scope and language', async () => {
    const own = vi.fn(async () => ({ default: { greeting: 'Labas' } }));
    const otherScope = vi.fn(async () => ({ default: { leaked: 'no' } }));
    const otherLanguage = vi.fn(async () => ({ default: { greeting: 'Hello' } }));

    const resolve = createTranslationResolver(
      {
        '../../lang/php_public_lt.json': own,
        '../../lang/php_public_en.json': otherLanguage,
        '../../lang/php_admin_lt.json': otherScope,
      },
      'public',
    );

    await expect(resolve('lt')).resolves.toEqual({ default: { greeting: 'Labas' } });
    expect(otherScope).not.toHaveBeenCalled();
    expect(otherLanguage).not.toHaveBeenCalled();
  });

  it('returns an empty catalogue for a locale with no matching file', async () => {
    const resolve = createTranslationResolver({}, 'public');

    await expect(resolve('de')).resolves.toEqual({ default: {} });
  });
});
