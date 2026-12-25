export interface PersonalRecord {
  id: string;
  kind: 'assigned' | 'followed' | 'duty';
  title: string;
  context: string | null;
  href: string;
}

let remembered: { userId: unknown; records: PersonalRecord[] } | null = null;

/** The last list, shown at once on the next open while a fresh one loads. Kept per user: a login can change without a reload. */
export function rememberedPersonalRecords(userId: unknown, records?: PersonalRecord[]): PersonalRecord[] | null {
  if (records) remembered = { userId, records };

  return remembered && remembered.userId === userId ? remembered.records : null;
}
