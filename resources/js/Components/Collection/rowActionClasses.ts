import { rowActionIconInk } from '@/Components/Patterns/rowActionIcons';

export { rowActionIconInk, rowActionPencilClass } from '@/Components/Patterns/rowActionIcons';

export const rowActionIconClass = [
  'flex size-8 items-center justify-center rounded-md border u-control transition-colors',
  rowActionIconInk,
  'pointer-coarse:size-11 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring disabled:pointer-events-none disabled:opacity-50',
].join(' ');

export const rowActionLabelledClass = [
  'inline-flex min-h-8 items-center gap-1.5 rounded-md border u-control pr-3 pl-2.5 text-[13px] font-semibold text-foreground normal-case tracking-normal transition-colors',
  'pointer-coarse:min-h-11 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring disabled:pointer-events-none disabled:opacity-50',
].join(' ');
