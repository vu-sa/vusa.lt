import { apiRequest } from '@/Composables/useApi';

import type { EmblemText } from '../ornament/ornamentText';
import type { CardBorder } from '../ornament/premium';
import type { OrnamentKind } from '../ornament/types';
import type { HeartGiver, OrnamentDraft, SavedTreeOrnament, TreeOrnamentData } from './types';

export class SeasonTreeApiError extends Error {}

async function send<T>(
  url: string,
  method: 'GET' | 'PUT' | 'PATCH' | 'POST',
  socketId: string | null,
  body?: unknown,
): Promise<T> {
  const result = await apiRequest<T>(url, {
    method,
    headers: socketId ? { 'X-Socket-ID': socketId } : undefined,
    body,
  });

  if (!result.ok || result.data === null) {
    const firstError = result.errors ? Object.values(result.errors)[0]?.[0] : undefined;
    throw new SeasonTreeApiError(result.status === 0 ? undefined : (result.message ?? firstError));
  }
  return result.data;
}

export function seasonTreeApi(year: number, socketId: () => string | null) {
  return {
    hang: (draft: OrnamentDraft & { x: number; y: number }) =>
      send<SavedTreeOrnament>(
        route('api.v1.admin.seasonTree.ornament.save', { year }),
        'PUT',
        socketId(),
        draft,
      ),
    greet: (greeting: string | null, border?: CardBorder) =>
      send<TreeOrnamentData>(
        route('api.v1.admin.seasonTree.ornament.greeting', { year }),
        'PATCH',
        socketId(),
        { greeting, ...(border ? { border } : {}) },
      ),
    heart: (id: string) =>
      send<{ id: string; hearts: number; hearted: boolean }>(
        route('api.v1.admin.seasonTree.ornaments.heart', { treeOrnament: id }),
        'POST',
        socketId(),
      ),
    hearts: (id: string) =>
      send<{ id: string; users: HeartGiver[] }>(
        route('api.v1.admin.seasonTree.ornaments.hearts', { treeOrnament: id }),
        'GET',
        null,
      ),
    openDoor: (day: number) =>
      send<{
        day: number;
        kind: OrnamentKind;
        emblem: EmblemText | null;
        opened_at: string;
        allowedKinds: OrnamentKind[];
      }>(route('api.v1.admin.seasonTree.doors.open', { year, day }), 'POST', socketId()),
    hideGreeting: (id: string) =>
      send<TreeOrnamentData>(
        route('api.v1.admin.seasonTree.ornaments.hideGreeting', { treeOrnament: id }),
        'POST',
        socketId(),
      ),
  };
}
