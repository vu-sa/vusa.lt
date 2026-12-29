import { ROW_LIST_PANEL_CLASS } from '@/Components/Patterns/panel';

export { ROW_LIST_PANEL_CLASS };

/** Open rules for a list meant for reading. */
export const ROW_LIST_CLASS = 'divide-y divide-border/60 border-y border-border';
/** A closed panel for collection rows and record-section lists. */
export const ROW_LIST_BOX_CLASS = ROW_LIST_PANEL_CLASS;
export const ROW_ITEM_BASE_CLASS = 'flex items-stretch';
/** Tint on press and while the record opens; the spinner itself is `u-pending-row`. A table row uses its own ring, see below. */
export const ROW_PENDING_CLASS = [
  'has-[[data-collection-open]:active]:bg-foreground/[0.09]',
  'has-[[data-collection-open][data-loading]]:bg-foreground/[0.09] has-[[data-collection-open][data-loading]]:u-pending-row',
].join(' ');
/** A pseudo-element on a `<tr>` becomes an extra column, so the ring stands in the last cell. */
export const TABLE_ROW_PENDING_CLASS = [
  'has-[[data-collection-open]:active]:bg-foreground/[0.09]',
  'has-[[data-collection-open][data-loading]]:bg-foreground/[0.09] has-[[data-collection-open][data-loading]]:[&>td:last-child]:u-pending-cell',
].join(' ');
export const ROW_ITEM_CLASS = `${ROW_ITEM_BASE_CLASS} transition-colors hover:bg-foreground/[0.05] ${ROW_PENDING_CLASS}`;
/** Padding for a `CollectionRow` placed in a row list item. */
export const ROW_PADDING_CLASS = 'px-3 py-2.5 sm:px-4';

/** An overview row's title and sub-line. */
export const ROW_TITLE_CLASS = 'text-[0.9375rem] font-medium text-foreground';
export const ROW_SUB_CLASS = 'text-xs text-muted-foreground';

/** How a short list sits: open rules, a closed panel, or dividers inside an existing frame. */
export type RowListFrame = 'rules' | 'box' | 'panel' | 'flush';

export const rowListClass = (frame: RowListFrame = 'rules'): string =>
  ({
    rules: ROW_LIST_CLASS,
    box: ROW_LIST_BOX_CLASS,
    panel: ROW_LIST_PANEL_CLASS,
    flush: 'divide-y divide-border/60',
  })[frame];

/** A row that is one link (or button) as a whole: row padding, full width, an inset focus ring. */
export const ROW_LINK_CLASS = [
  'flex w-full min-w-0 items-start gap-3 text-left transition-colors',
  'active:bg-foreground/[0.09] data-loading:bg-foreground/[0.09] data-loading:u-pending-row',
  ROW_PADDING_CLASS,
  'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring pointer-coarse:min-h-11',
].join(' ');

/** Inactive rows go grey rather than transparent: opacity would drag their already muted text below 4.5:1. Photos have no text to lose. */
export const ROW_MUTED_CLASS = [
  'text-muted-foreground [&_.text-foreground:not(:hover)]:text-muted-foreground',
  '[&_.font-semibold]:font-normal [&_img]:opacity-50 [&_img]:grayscale',
].join(' ');
