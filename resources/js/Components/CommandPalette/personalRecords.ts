import { apiRequest } from '@/Composables/apiRequest';

export interface PersonalRecord {
  id: string;
  kind: 'assigned' | 'followed' | 'duty';
  title: string;
  context: string | null;
  href: string;
}

let remembered: { userId: unknown; records: PersonalRecord[] } | null = null;

/** The last list, shown at once on the next open while a fresh one loads. Kept per user: a login can change without a reload. */
export function rememberedPersonalRecords(
  userId: unknown,
  records?: PersonalRecord[],
): PersonalRecord[] | null {
  if (records) remembered = { userId, records };

  return remembered && remembered.userId === userId ? remembered.records : null;
}

/** Long enough to cover pointing at the field and then opening it, short enough to notice a new follow. */
const FRESH_FOR_MS = 10_000;
let latest: { userId: unknown; at: number; request: Promise<PersonalRecord[] | null> } | null =
  null;

/** Null when they could not be loaded; a failure is not kept. */
export function loadPersonalRecords(userId: unknown): Promise<PersonalRecord[] | null> {
  if (latest && latest.userId === userId && Date.now() - latest.at < FRESH_FOR_MS)
    return latest.request;

  const request = apiRequest<PersonalRecord[]>(route('api.v1.admin.commandPalette.personalRecords'))
    .then(({ ok, data }) => (ok ? rememberedPersonalRecords(userId, data ?? []) : null))
    .catch(() => null)
    .then((records) => {
      if (!records && latest?.request === request) latest = null;

      return records;
    });
  latest = { userId, at: Date.now(), request };

  return request;
}

export function forgetPersonalRecords(): void {
  remembered = null;
  latest = null;
}
