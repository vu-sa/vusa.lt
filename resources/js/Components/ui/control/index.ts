import type { VariantProps } from 'class-variance-authority';
import { cva } from 'class-variance-authority';

/**
 * The bordered uppercase control both surfaces use for filter chips, the Filtrai / Rikiuoti
 * triggers and popover triggers. `active` means "this narrows what you see", not "hovered".
 */
export const controlVariants = cva(
  [
    'inline-flex shrink-0 items-center justify-center gap-2 rounded-md border',
    'font-(--label-weight) transition-colors',
    'outline-none focus-visible:ring-[3px] focus-visible:ring-ring/40',
    'disabled:pointer-events-none disabled:opacity-50 [&_svg]:shrink-0',
  ],
  {
    variants: {
      size: {
        sm: 'h-8 px-3 text-xs pointer-coarse:min-h-11',
        md: 'h-9 px-3 text-sm pointer-coarse:min-h-11',
        default: 'h-10 px-3 sm:px-4 pointer-coarse:min-h-11',
      },
      voice: {
        brand: 'tracking-wide uppercase',
        sentence: 'tracking-normal normal-case',
      },
      active: {
        true: 'border-brand bg-brand/5 text-brand [backdrop-filter:var(--surface-blur)] hover:bg-brand/10',
        false: 'u-control text-foreground [--button-outline-fill:var(--control-fill)]',
      },
    },
    compoundVariants: [
      // As large as the search field it stands beside.
      { size: 'default', voice: 'sentence', class: 'text-sm' },
      { size: 'default', voice: 'brand', class: 'text-xs' },
    ],
    defaultVariants: {
      size: 'default',
      voice: 'brand',
      active: false,
    },
  },
);

/** The small count square that rides inside an active control ("Filtrai 3"). */
export const controlCountClass =
  'flex h-4 min-w-4 items-center justify-center rounded-xs bg-brand-fill px-1 tabular-nums text-2xs leading-none text-brand-foreground';

/** The toggle's height beside `md` controls and a `sm` search field. */
export const segmentGroupCompactClass = 'h-9 pointer-coarse:h-11';

/** A segmented toggle (view modes): one hairline frame, the chosen segment is brand-filled. */
export const segmentGroupClass =
  'inline-flex h-10 shrink-0 rounded-md border u-control-ground p-0.5 [--button-outline-fill:var(--control-fill)] pointer-coarse:h-11';

export const segmentVariants = cva(
  [
    'flex h-full items-center justify-center gap-1.5 rounded-sm px-3',
    'text-xs font-(--label-weight) tracking-wide uppercase transition-colors',
    'outline-none focus-visible:ring-[3px] focus-visible:ring-ring/40 [&_svg]:size-4 [&_svg]:shrink-0',
  ],
  {
    variants: {
      active: {
        true: 'bg-brand-fill text-brand-foreground',
        false: 'text-muted-foreground hover:text-foreground',
      },
    },
    defaultVariants: {
      active: false,
    },
  },
);

/** A previous/next button under a record's plate. */
export const stepButtonClass = [
  'flex h-8 items-center justify-center rounded-md border u-control text-muted-foreground transition-colors pointer-coarse:h-11',
  'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
];

/** An icon button inside a line of facts; its touch area reaches past the box, so the line keeps its height. */
export const inlineIconButtonClass = [
  'relative flex size-6 shrink-0 items-center justify-center rounded-md text-muted-foreground before:absolute before:-inset-2.5',
  'hover:bg-foreground/[0.07] hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
];

/** The search field that opens a filter band; the same field as `ui/input`. */
export const searchFieldClass = [
  'h-10 w-full rounded-md border border-border bg-field pl-10 pr-9 text-base text-foreground sm:text-sm pointer-coarse:h-11',
  'placeholder:text-muted-foreground transition-[color,background-color,border-color,box-shadow] outline-none focus-visible:border-brand focus-visible:ring-2 focus-visible:ring-brand/20',
].join(' ');

export type ControlVariants = VariantProps<typeof controlVariants>;
export type SegmentVariants = VariantProps<typeof segmentVariants>;
