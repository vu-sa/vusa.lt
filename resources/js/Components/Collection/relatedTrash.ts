/** One record of `api.v1.admin.trash.related` (`App\Actions\Trash\ResolveRelatedTrash`). */
export interface RelatedTrashItem {
  collection: RelatedTrashCollection;
  id: string;
  name: string;
  context: string | null;
  deleted_at: string | null;
  /** A person's term in the duty they are listed under. */
  start_date: string | null;
  end_date: string | null;
  /** A running term, or a duty type whose responsibilities return with it. */
  gives_access: boolean;
  ticked: boolean;
  /** The record above it cannot come back without this one. */
  required: boolean;
  children: RelatedTrashItem[];
}

export interface RelatedTrash {
  items: RelatedTrashItem[];
  /** Records left out over the server's limit. */
  omitted: number;
}

/** `ResolveRelatedTrash::COLLECTIONS`, with each one's noun in `entities.php`. */
export const RELATED_TRASH_ENTITIES = {
  calendar: 'calendar',
  duties: 'duty',
  dutyTypes: 'dutyType',
  institutions: 'institution',
  institutionTypes: 'institutionType',
  meetings: 'meeting',
  news: 'news',
  pages: 'page',
  users: 'user',
} as const;

export type RelatedTrashCollection = keyof typeof RELATED_TRASH_ENTITIES;

export const hasRelatedTrash = (collection: string): collection is RelatedTrashCollection =>
  collection in RELATED_TRASH_ENTITIES;

export const relatedKey = (item: Pick<RelatedTrashItem, 'collection' | 'id'>) =>
  `${item.collection}:${item.id}`;

/** The keys ticked when the dialog opens. A record listed twice shares one tick. */
export function initiallyTicked(items: RelatedTrashItem[]): Set<string> {
  return new Set(
    items.flatMap((item) => [
      ...(item.ticked ? [relatedKey(item)] : []),
      ...initiallyTicked(item.children),
    ]),
  );
}

/** What comes back: ticked or required, and under something that comes back too. */
export function chosenRecords(
  items: RelatedTrashItem[],
  ticked: ReadonlySet<string>,
): Map<string, RelatedTrashItem> {
  const chosen = new Map<string, RelatedTrashItem>();

  for (const item of items) {
    if (!item.required && !ticked.has(relatedKey(item))) continue;
    chosen.set(relatedKey(item), item);
    chosenRecords(item.children, ticked).forEach((child, key) => chosen.set(key, child));
  }

  return chosen;
}
