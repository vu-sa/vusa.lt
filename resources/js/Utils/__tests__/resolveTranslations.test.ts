import { describe, expect, it, vi } from 'vitest';

import { createTranslationResolver } from '../resolveTranslations';

describe('createTranslationResolver', () => {
  it('merges JSON and scoped PHP catalogues with PHP keys taking precedence', async () => {
    const jsonLoader = vi.fn(async () => ({ default: { shared: 'from-json', onlyJson: 'yes' } }));
    const phpLoader = vi.fn(async () => ({ default: { shared: 'from-php', onlyPhp: 'yes' } }));
    const otherScopeLoader = vi.fn(async () => ({ default: { leaked: 'no' } }));

    const resolve = createTranslationResolver({
      '../../lang/lt.json': jsonLoader,
      '../../lang/php_public_lt.json': phpLoader,
      '../../lang/php_admin_lt.json': otherScopeLoader,
    }, 'public');

    await expect(resolve('lt')).resolves.toEqual({
      default: {
        shared: 'from-php',
        onlyJson: 'yes',
        onlyPhp: 'yes',
      },
    });
    expect(otherScopeLoader).not.toHaveBeenCalled();
  });

  it('returns an empty catalogue for a locale with no matching files', async () => {
    const resolve = createTranslationResolver({}, 'public');

    await expect(resolve('de')).resolves.toEqual({ default: {} });
  });
});
