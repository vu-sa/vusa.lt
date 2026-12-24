import type { ActivityChange, ActivityEntry, ActivityEvent } from '@/Types/activityLog';

import type { ApiRoutes } from './emptyApi';

const people = {
  austeja: { id: 'user-1', name: 'Austėja Petrauskaitė', profile_photo_path: null },
  domas: { id: 'user-2', name: 'Domas Kazlauskas', profile_photo_path: null },
};

type HistoryRow = [event: ActivityEvent, createdAt: string, causer: keyof typeof people | null, changes?: ActivityChange[]];

const change = (key: string, label: string, old: string | null, next: string | null, type: ActivityChange['type'] = 'text'): ActivityChange => ({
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
  const data = rows.map(([event, created_at, causer, changes = []], index): ActivityEntry => ({
    id: rows.length - index,
    event,
    created_at,
    causer: causer && people[causer],
    subject: { type, id: '1', label, is_root: true },
    changes,
  }));

  return { 'activityLog.index': { data, meta: { cursor: { next: null, prev: null, per_page: 20, has_more: false } } } };
}

const eventRows: HistoryRow[] = [
  ['updated', '2026-11-18T14:40:00Z', 'austeja', [
    change('location', 'vieta', 'Trakai', 'Molėtai', 'json'),
    change('hero_style', 'renginio vaizdas', 'Nuotrauka šalia', 'Didelė kortelė', 'enum'),
  ]],
  ['updated', '2026-10-06T08:20:00Z', 'domas', [change('is_draft', 'juodraštis?', 'Taip', 'Ne', 'boolean')]],
  ['updated', '2026-09-21T11:05:00Z', 'domas', [
    change('date', 'pradžia', '2026-08-24 10:00', '2026-08-25 10:00', 'datetime'),
    change('end_date', 'pabaiga', null, '2026-08-27 15:00', 'datetime'),
    change('event_type_id', 'renginio tipas', null, 'Stovykla', 'relation'),
  ]],
  ['created', '2026-09-02T09:15:00Z', 'austeja'],
];

export const eventHistory = activityRoutes('calendar', 'Pirmakursių stovykla', eventRows);

export const eventAddressHistory = activityRoutes('calendar', 'Pirmakursių stovykla', [
  ['updated', '2026-11-18T14:40:00Z', 'austeja', [change('permalink', 'nuolatinė nuoroda', 'pirmakursiu-stovykla-2026', 'pirmakursiu-stovykla', 'json')]],
  ['updated', '2026-10-12T12:30:00Z', 'domas', [
    change('title', 'pavadinimas', 'Stovykla', 'Pirmakursių stovykla', 'json'),
    change('permalink', 'nuolatinė nuoroda', 'stovykla', 'pirmakursiu-stovykla-2026', 'json'),
  ]],
  ...eventRows.slice(1),
]);

/** The time of an announced meeting is changed by the system, so that entry has no person. */
export const meetingEventHistory = activityRoutes('calendar', 'VU SA parlamento posėdis', [
  ['updated', '2026-11-18T14:40:00Z', null, [change('date', 'pradžia', '2026-10-07 19:00', '2026-10-14 19:00', 'datetime')]],
  ['created', '2026-09-02T09:15:00Z', 'austeja'],
]);

export const bannerHistory = activityRoutes('banner', 'Tapk VU SA nariu', [
  ['updated', '2026-11-18T14:40:00Z', 'domas', [
    change('link_url', 'nuoroda', 'https://www.vusa.lt/nariai', 'https://www.vusa.lt/tapk-nariu'),
    change('is_active', 'aktyvus?', 'Ne', 'Taip', 'boolean'),
  ]],
  ['updated', '2026-10-06T08:20:00Z', 'austeja', [change('title', 'pavadinimas', 'Stok į VU SA', 'Tapk VU SA nariu')]],
  ['created', '2026-09-02T09:15:00Z', 'austeja'],
]);
