import { usePage } from '@inertiajs/vue3';
import { flushPromises } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { apiRequest } from '@/Composables/apiRequest';
import { createMockPage } from '@/tests/helpers/createMockPage';

import { useCalendarFetch } from '../ContentService';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/apiRequest', () => ({
  apiRequest: vi.fn(),
}));

describe('useCalendarFetch', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        app: { locale: 'lt' },
        tenant: { alias: 'vusa' },
      }),
    );
    vi.mocked(apiRequest).mockResolvedValue({
      ok: true,
      status: 200,
      headers: null,
      data: [],
      body: [],
      message: null,
      errors: null,
      meta: null,
    });
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('bases the initial calendar window on Europe/Vilnius today instead of UTC/local date', async () => {
    vi.useFakeTimers();
    // 2026-09-18 22:30 UTC is already 2026-09-19 01:30 in Europe/Vilnius.
    vi.setSystemTime(new Date('2026-09-18T22:30:00Z'));

    useCalendarFetch();
    await flushPromises();

    expect(apiRequest).toHaveBeenCalledOnce();
    const url = vi.mocked(apiRequest).mock.calls[0]?.[0] ?? '';
    expect(url).toContain('date_from=2025-09-19');
    expect(url).toContain('date_to=2026-12-18');
  });
});
