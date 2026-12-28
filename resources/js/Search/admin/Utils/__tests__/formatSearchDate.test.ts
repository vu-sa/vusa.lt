import { getActiveLanguage } from 'laravel-vue-i18n';
import { describe, expect, it, vi } from 'vite-plus/test';

import { formatSearchDate, formatSearchDateTime } from '../searchHitMappers';

const timestamp = Date.UTC(2026, 2, 5, 12) / 1000;

describe('search result dates', () => {
  it('follow the interface language', () => {
    vi.mocked(getActiveLanguage).mockReturnValue('en');
    expect(formatSearchDate(timestamp)).toContain('Mar');
    expect(formatSearchDateTime(timestamp)).toContain('Mar');

    vi.mocked(getActiveLanguage).mockReturnValue('lt');
    expect(formatSearchDate(timestamp)).not.toContain('Mar');
  });
});
