import { CalendarClock } from '@lucide/vue';
import { describe, expect, it } from 'vite-plus/test';

import { contentStatuses } from '@/Constants/statusIcons';
import type { NewsSearchResult } from '@/Search/core/types';

import { newsStatus } from '../newsStatus';

const news = (overrides: Partial<NewsSearchResult>): NewsSearchResult => ({
  id: '1',
  title: 'Naujiena',
  lang: 'lt',
  draft: false,
  ...overrides,
});

describe('newsStatus', () => {
  const now = Date.UTC(2026, 8, 23);

  it('shows drafts even when their publish time is in the future', () => {
    expect(newsStatus(news({ draft: true, publish_time: (now + 86_400_000) / 1000 }), now)).toBe(
      contentStatuses.draft,
    );
  });

  it('shows published articles with a future publish time as scheduled', () => {
    const status = newsStatus(news({ publish_time: (now + 86_400_000) / 1000 }), now);
    expect(status).toBe(contentStatuses.scheduled);
    expect(status).toMatchObject({ label: 'Suplanuota', role: 'success', icon: CalendarClock });
  });

  it('shows published articles once their publish time arrives', () => {
    expect(newsStatus(news({ publish_time: now / 1000 }), now)).toBe(contentStatuses.published);
  });
});
