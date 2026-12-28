import type {
  ActivityChange,
  ActivityEntry,
  ActivityEvent,
  ActivityRelationChange,
} from '@/Types/activityLog';

import type { ApiRoutes } from './emptyApi';

const people = {
  austeja: { id: 'user-1', name: 'Austėja Petrauskaitė', profile_photo_path: null },
  domas: { id: 'user-2', name: 'Domas Kazlauskas', profile_photo_path: null },
};

type HistoryRow = [
  event: ActivityEvent,
  createdAt: string,
  causer: keyof typeof people,
  changes?: ActivityChange[],
  relation?: ActivityRelationChange,
];

const change = (
  key: string,
  label: string,
  old: string | null,
  next: string | null,
  type: ActivityChange['type'] = 'text',
): ActivityChange => ({
  key,
  label,
  type,
  old,
  new: next,
  old_display: old,
  new_display: next,
});

/** What "Pakeitimų istorija" answers with for one record, newest first. */
function activityRoutes(type: string, label: string, rows: HistoryRow[]): ApiRoutes {
  const data = rows.map(
    ([event, created_at, causer, changes = [], relation], index): ActivityEntry => ({
      id: rows.length - index,
      event,
      created_at,
      causer: people[causer],
      subject: { type, id: '1', label, is_root: true },
      changes,
      ...(relation && { relation_change: relation }),
    }),
  );

  return {
    'activityLog.index': {
      data,
      meta: { cursor: { next: null, prev: null, per_page: 20, has_more: false } },
    },
  };
}

const eventRows: HistoryRow[] = [
  [
    'updated',
    '2026-11-18T14:40:00Z',
    'austeja',
    [
      change('location', 'Vieta', 'Trakai', 'Molėtai', 'json'),
      change(
        'description.lt',
        'Aprašymas (LT)',
        'Dvi dienos su būsimais kursiokais.',
        'Trys dienos su būsimais kursiokais.',
        'diff',
      ),
      change('hero_style', 'Renginio vaizdas', 'Nuotrauka šalia', 'Didelė kortelė', 'enum'),
    ],
  ],
  [
    'updated',
    '2026-10-06T08:20:00Z',
    'domas',
    [change('is_draft', 'Juodraštis?', 'Taip', 'Ne', 'boolean')],
  ],
  [
    'updated',
    '2026-09-21T11:05:00Z',
    'domas',
    [
      change('date', 'Pradžia', '2026-08-24 10:00', '2026-08-25 10:00', 'datetime'),
      change('end_date', 'Pabaiga', null, '2026-08-27 15:00', 'datetime'),
      change('event_type_id', 'Renginio tipas', null, 'Stovykla', 'relation'),
    ],
  ],
  ['created', '2026-09-02T09:15:00Z', 'austeja'],
];

export const eventHistory = activityRoutes('calendar', 'Pirmakursių stovykla', eventRows);

export const eventAddressHistory = activityRoutes('calendar', 'Pirmakursių stovykla', [
  [
    'updated',
    '2026-11-18T14:40:00Z',
    'austeja',
    [
      change(
        'permalink',
        'Nuolatinė nuoroda',
        'pirmakursiu-stovykla-2026',
        'pirmakursiu-stovykla',
        'json',
      ),
    ],
  ],
  [
    'updated',
    '2026-10-12T12:30:00Z',
    'domas',
    [
      change('title', 'Pavadinimas', 'Stovykla', 'Pirmakursių stovykla', 'json'),
      change('permalink', 'Nuolatinė nuoroda', 'stovykla', 'pirmakursiu-stovykla-2026', 'json'),
    ],
  ],
  ...eventRows.slice(1),
]);

/** Moving the meeting moves its event too, under the name of whoever moved it. */
export const meetingEventHistory = activityRoutes('calendar', 'VU SA parlamento posėdis', [
  [
    'updated',
    '2026-11-18T14:40:00Z',
    'domas',
    [change('date', 'Pradžia', '2026-10-07 19:00', '2026-10-14 19:00', 'datetime')],
  ],
  [
    'relation_updated',
    '2026-09-02T09:15:00Z',
    'austeja',
    [],
    {
      relation: 'meeting',
      label: 'Posėdis',
      attached: [
        { id: 'meeting-1', label: '2026 spalio 07 d. 19.00 val. posėdis (VU SA parlamentas)' },
      ],
      detached: [],
    },
  ],
  ['created', '2026-09-02T09:15:00Z', 'austeja'],
]);

export const bannerHistory = activityRoutes('banner', 'Tapk VU SA nariu', [
  [
    'updated',
    '2026-11-18T14:40:00Z',
    'domas',
    [
      change('link_url', 'Nuoroda', 'https://www.vusa.lt/nariai', 'https://www.vusa.lt/tapk-nariu'),
      change('is_active', 'Aktyvus?', 'Ne', 'Taip', 'boolean'),
    ],
  ],
  [
    'updated',
    '2026-10-06T08:20:00Z',
    'austeja',
    [change('title', 'Pavadinimas', 'Stok į VU SA', 'Tapk VU SA nariu')],
  ],
  ['created', '2026-09-02T09:15:00Z', 'austeja'],
]);

export const navigationHistory = activityRoutes('navigation', 'Stipendijos', [
  [
    'updated',
    '2026-11-18T14:40:00Z',
    'domas',
    [
      change('url', 'Nuoroda', '/lt/socialines-stipendijos', '/lt/stipendijos'),
      change('is_active', 'Aktyvus?', 'Ne', 'Taip', 'boolean'),
    ],
  ],
  [
    'updated',
    '2026-10-06T08:20:00Z',
    'austeja',
    [change('name', 'Pavadinimas', 'Parama studentams', 'Stipendijos')],
  ],
  ['created', '2026-09-02T09:15:00Z', 'austeja'],
]);

export const navigationMenuHistory = activityRoutes('navigation', 'Studentams', [
  [
    'updated',
    '2026-11-18T14:40:00Z',
    'domas',
    [change('is_active', 'Aktyvus?', 'Ne', 'Taip', 'boolean')],
  ],
  [
    'updated',
    '2026-10-06T08:20:00Z',
    'austeja',
    [change('name', 'Pavadinimas', 'Studijos', 'Studentams')],
  ],
  ['created', '2026-09-02T09:15:00Z', 'austeja'],
]);

export const quickLinkHistory = activityRoutes('quick_link', 'Stipendijos', [
  [
    'updated',
    '2026-11-18T14:40:00Z',
    'domas',
    [
      change('link', 'Nuoroda', '/lt/socialines-stipendijos', '/lt/stipendijos'),
      change('is_important', 'Svarbi nuoroda?', 'Ne', 'Taip', 'boolean'),
    ],
  ],
  [
    'updated',
    '2026-10-06T08:20:00Z',
    'austeja',
    [change('text', 'Mygtuko tekstas', 'Parama', 'Stipendijos')],
  ],
  ['created', '2026-09-02T09:15:00Z', 'austeja'],
]);

/** Neutral fallback history for form stories that do not supply their own. */
export const defaultHistory = activityRoutes('record', 'Įrašas', [
  ['updated', '2026-11-18T14:40:00Z', 'domas'],
  ['created', '2026-09-02T09:15:00Z', 'austeja'],
]);
