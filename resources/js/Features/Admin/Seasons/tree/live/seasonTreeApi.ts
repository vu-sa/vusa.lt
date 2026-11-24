import type { CardBorder } from '../ornament/premium';
import type { OrnamentKind } from '../ornament/types';
import type { OrnamentDraft, TreeOrnamentData } from './types';

export class SeasonTreeApiError extends Error {}

interface Envelope<T> {
  success: boolean;
  data?: T;
  message?: string;
}

/**
 * Plain fetch rather than Inertia: these answer with JSON and must not reload the page. The socket id
 * lets the server skip echoing the change back to this tab.
 */
async function send<T>(url: string, method: 'PUT' | 'PATCH' | 'POST', csrf: string, socketId: string | null, body?: unknown): Promise<T> {
  const response = await fetch(url, {
    method,
    credentials: 'same-origin',
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrf,
      'X-Requested-With': 'XMLHttpRequest',
      ...(socketId ? { 'X-Socket-ID': socketId } : {}),
    },
    body: body === undefined ? undefined : JSON.stringify(body),
  });

  const payload = (await response.json().catch(() => ({}))) as Envelope<T> & { errors?: Record<string, string[]> };
  if (!response.ok || !payload.success || payload.data === undefined) {
    const firstError = payload.errors ? Object.values(payload.errors)[0]?.[0] : undefined;
    throw new SeasonTreeApiError(payload.message ?? firstError ?? response.statusText);
  }
  return payload.data;
}

export function seasonTreeApi(year: number, csrf: () => string, socketId: () => string | null) {
  return {
    hang: (draft: OrnamentDraft & { x: number; y: number }) =>
      send<TreeOrnamentData>(route('api.v1.admin.seasonTree.ornament.save', { year }), 'PUT', csrf(), socketId(), draft),
    greet: (greeting: string | null, border?: CardBorder) =>
      send<TreeOrnamentData>(route('api.v1.admin.seasonTree.ornament.greeting', { year }), 'PATCH', csrf(), socketId(), { greeting, ...(border ? { border } : {}) }),
    heart: (id: string) =>
      send<{ id: string; hearts: number; hearted: boolean }>(route('api.v1.admin.seasonTree.ornaments.heart', { treeOrnament: id }), 'POST', csrf(), socketId()),
    openDoor: (day: number) =>
      send<{ day: number; kind: OrnamentKind; opened_at: string; allowedKinds: OrnamentKind[] }>(route('api.v1.admin.seasonTree.doors.open', { year, day }), 'POST', csrf(), socketId()),
    hideGreeting: (id: string) =>
      send<TreeOrnamentData>(route('api.v1.admin.seasonTree.ornaments.hideGreeting', { treeOrnament: id }), 'POST', csrf(), socketId()),
  };
}
