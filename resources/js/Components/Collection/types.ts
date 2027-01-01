import type { HistoryKeepingEntity } from '@/Components/Archive/types';

export interface CollectionQuickFilter {
  id: string;
  label: string;
  active: boolean;
  /** Its count just changed under the reader. */
  changed?: boolean;
  spotlight?: { id: string; title: string; description: string };
}

/** A column of the table view. Cells render through `CollectionPage`'s `cell` slot. */
export interface CollectionColumn {
  key: string;
  label: string;
  class?: string;
  /**
   * The source field this column sorts by. The header becomes a sort toggle when the source
   * offers both `field:asc` and `field:desc` — a Typesense collection only sorts on fields it
   * indexed as sortable, so the source, not the page, decides.
   */
  sortField?: string;
  /** Always shown, and left out of the "Stulpeliai" menu. Does not control sticky positioning; the first column is always shown. */
  pinned?: boolean;
  /** Starts off; "Stulpeliai" can turn it on, and that choice is remembered. */
  defaultHidden?: boolean;
}

/** Keys of `App\Support\TrashCollections::MODELS`. */
export type TrashResource =
  | 'banners'
  | 'calendar'
  | 'duties'
  | 'dutyTypes'
  | 'eventTypes'
  | 'forms'
  | 'institutions'
  | 'institutionTypes'
  | 'meetings'
  | 'navigation'
  | 'news'
  | 'pages'
  | 'problems'
  | 'quickLinks'
  | 'resources'
  | 'studyPrograms'
  | 'studySets'
  | 'surveys'
  | 'surveyTemplates'
  | 'tags'
  | 'users';

/** Trash is a filter over the same collection (.ai/rules/js-pages-admin.md), not its own page. */
export interface CollectionTrash {
  /** Whose bulk restore and permanent delete the trash view offers. */
  resource: TrashResource;
  /** Soft-deleted records the viewer may restore; the control hides at zero. */
  count: number;
  active: boolean;
}

/** A record that is archived instead of deleted once it has history. */
export interface KeptRecord {
  entity: HistoryKeepingEntity;
  id: string;
  name: string;
  note?: string;
  onArchived: () => void;
}

export interface CollectionDialog {
  title: string;
  description?: string;
  confirmLabel: string;
  destructive: boolean;
  keepsHistory?: KeptRecord;
}
