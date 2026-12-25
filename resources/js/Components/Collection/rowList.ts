import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { ATTACH_TO_SECTION_RULE_CLASS } from '@/Components/Patterns/sectionSpacing';

/** The hairline list every rows view and record-section list share, so the two read as one vocabulary. */
export const ROW_LIST_CLASS = 'divide-y divide-border/60 border-y border-border';
/** Directly under a section header: its rule is the box's top edge, so one row never sits between three lines. */
export const ROW_LIST_BOXED_CLASS = `${ATTACH_TO_SECTION_RULE_CLASS} u-panel-ground divide-y divide-border/60 rounded-b-lg border-x border-b border-border`;
/** A boxed list under a subheading, which draws no rule of its own. */
export const ROW_LIST_BOX_CLASS = 'u-panel divide-y divide-border/60 overflow-hidden';
/** A closed panel on an overview page, holding rows you act on. */
export const ROW_LIST_PANEL_CLASS = `${PANEL_CLASS} divide-y divide-border/60`;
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

/** How a short list sits: ruled like a rows view, a box, a box under its section header's rule, an overview page's glassy panel, or dividers only inside a box that has its own border. */
export type RowListFrame = 'rules' | 'box' | 'attached' | 'panel' | 'flush';

export const rowListClass = (frame: RowListFrame = 'rules'): string => ({
  rules: ROW_LIST_CLASS,
  box: ROW_LIST_BOX_CLASS,
  attached: ROW_LIST_BOXED_CLASS,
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

/** Inactive rows go grey rather than transparent: opacity would drag their already muted text below 4.5:1. */
export const ROW_MUTED_CLASS = 'text-muted-foreground [&_.text-foreground:not(:hover)]:text-muted-foreground';
