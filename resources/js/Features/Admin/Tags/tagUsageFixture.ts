interface TagUsageItem {
  id: number;
  title: string;
  tenant: string;
  lang: string | null;
  date: string | null;
  edit_url: string | null;
}

export const tagUsage = {
  news: {
    total: 1,
    items: [
      {
        id: 1,
        title: 'Studijų tvarkos pakeitimai',
        tenant: 'VU SA',
        lang: 'lt',
        date: '2026-11-18 14:40:00',
        edit_url: '/mock/news.edit?news=1',
      },
    ],
  },
  pages: {
    total: 1,
    items: [
      {
        id: 1,
        title: 'Akademinė informacija',
        tenant: 'VU SA',
        lang: 'lt',
        date: '2026-09-02 09:15:00',
        edit_url: null,
      },
    ],
  },
  calendar: {
    total: 1,
    items: [
      {
        id: 1,
        title: 'Studijų klausimų konsultacija',
        tenant: 'VU SA MIF',
        lang: null,
        date: '2026-11-24 16:00:00',
        edit_url: null,
      },
    ],
  },
} satisfies Record<'news' | 'pages' | 'calendar', { total: number; items: TagUsageItem[] }>;
