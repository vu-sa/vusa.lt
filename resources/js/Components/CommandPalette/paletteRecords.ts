import { apiRequest } from '@/Composables/apiRequest';
import { foldText } from '@/Search/admin/wikiSearch';
import { ModelEnum } from '@/Types/enums';

/** Record types too small for the search engine, with the mark and the noun each row shows. */
export const PALETTE_RECORD_TYPES = {
  institutionTypes: { type: ModelEnum.INSTITUTION_TYPE, entity: 'institutionType' },
  dutyTypes: { type: ModelEnum.DUTY_TYPE, entity: 'dutyType' },
  eventTypes: { type: ModelEnum.EVENT_TYPE, entity: 'eventType' },
  tags: { type: ModelEnum.TAG, entity: 'tag' },
  resourceCategories: { type: ModelEnum.RESOURCE, entity: 'resourceCategory' },
  problemCategories: { type: ModelEnum.PROBLEM, entity: 'problemCategory' },
  studyPrograms: { type: ModelEnum.STUDY_PROGRAM, entity: 'studyProgram' },
  forms: { type: ModelEnum.FORM, entity: 'form' },
  roles: { type: ModelEnum.ROLE, entity: 'role' },
  tenants: { type: ModelEnum.TENANT, entity: 'tenant' },
  mailingLists: { type: ModelEnum.MAILING_LIST, entity: 'mailingList' },
} as const;

type PaletteRecordKey = keyof typeof PALETTE_RECORD_TYPES;

export interface PaletteRecord {
  id: string;
  key: PaletteRecordKey;
  title: string;
  /** The other language's name, or a short name or address. */
  alt: string | null;
  url: string;
}

interface RecordGroup {
  key: PaletteRecordKey;
  items: Omit<PaletteRecord, 'key'>[];
}

/** Names, rights and the language change while the app stays open. */
const FRESH_FOR_MS = 60_000;
let cached: { key: string; at: number; request: Promise<PaletteRecord[]> } | null = null;

/** A failure is not kept. */
export function loadPaletteRecords(userId: unknown): Promise<PaletteRecord[]> {
  const key = `${userId}-${document.documentElement.lang}`;
  if (cached?.key === key && Date.now() - cached.at < FRESH_FOR_MS) return cached.request;

  const request = apiRequest<{ groups?: RecordGroup[] }>(
    route('api.v1.admin.commandPalette.records'),
  )
    .then(({ ok, data }) => (ok ? (data?.groups ?? null) : null))
    .catch(() => null)
    .then((groups) => {
      if (!groups && cached?.request === request) cached = null;

      return (groups ?? [])
        .filter(({ key }) => key in PALETTE_RECORD_TYPES)
        .flatMap(({ key, items }) => items.map((item) => ({ ...item, key })));
    });
  cached = { key, at: Date.now(), request };

  return request;
}

/** Every typed word has to appear in a name; names that start with the query come first. */
export function searchPaletteRecords(
  records: PaletteRecord[],
  query: string,
  limit = 5,
): PaletteRecord[] {
  const needle = foldText(query.trim());
  if (needle.length < 2) return [];
  const words = needle.split(/\s+/);

  return records
    .map((record) => {
      const title = foldText(record.title);
      const names = `${title} ${foldText(record.alt ?? '')}`;
      const starts = title.startsWith(needle) || foldText(record.alt ?? '').startsWith(needle);

      return { record, rank: words.every((word) => names.includes(word)) ? (starts ? 0 : 1) : -1 };
    })
    .filter(({ rank }) => rank >= 0)
    .sort((a, b) => a.rank - b.rank)
    .slice(0, limit)
    .map(({ record }) => record);
}
