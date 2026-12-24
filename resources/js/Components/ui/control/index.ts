import type { VariantProps } from 'class-variance-authority';
import { cva } from 'class-variance-authority';

/**
 * The bordered uppercase control both surfaces use for filter chips, the Filtrai / Rikiuoti
 * triggers and popover triggers. `active` means "this narrows what you see", not "hovered".
 */
export const controlVariants = cva(
  [
    'inline-flex shrink-0 items-center justify-center gap-2 rounded-md border',
    'text-xs font-(--action-weight) transition-colors',
    'outline-none focus-visible:ring-[3px] focus-visible:ring-ring/40',
    'disabled:pointer-events-none disabled:opacity-50 [&_svg]:shrink-0',
  ],
  {
    variants: {
      size: {
        sm: 'h-8 px-3 pointer-coarse:min-h-11',
        default: 'h-11 px-3 sm:px-4',
      },
      voice: {
        brand: 'uppercase tracking-wide',
        sentence: 'normal-case tracking-normal',
      },
      active: {
        true: 'border-brand bg-brand/5 text-brand [backdrop-filter:var(--surface-blur)] hover:bg-brand/10',
        false: 'u-control text-foreground [--button-outline-fill:var(--control-fill)]',
      },
    },
    compoundVariants: [
      // As large as the search field it stands beside.
      { size: 'default', voice: 'sentence', class: 'text-sm' },
    ],
    defaultVariants: {
      size: 'default',
      voice: 'brand',
      active: false,
    },
  },
);

/** The small count square that rides inside an active control ("Filtrai 3"). */
export const controlCountClass = 'flex h-4 min-w-4 items-center justify-center rounded-xs bg-brand-fill px-1 font-mono text-[0.625rem] leading-none text-brand-foreground';

/** A segmented toggle (view modes): one hairline frame, the chosen segment is brand-filled. */
export const segmentGroupClass = 'inline-flex h-11 shrink-0 rounded-md border u-control-ground p-0.5 [--button-outline-fill:var(--control-fill)] pointer-coarse:h-12';

export const segmentVariants = cva(
  [
    'flex h-full items-center justify-center gap-1.5 rounded-sm px-3',
    'text-xs font-(--caps-weight) uppercase tracking-wide transition-colors',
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

/** The search field that opens a filter band; the same field as `ui/input`. */
export const searchFieldClass = [
  'h-11 w-full rounded-md border border-border bg-field pl-10 pr-9 text-sm text-foreground',
  'placeholder:text-muted-foreground transition-colors outline-none focus-visible:border-brand focus-visible:ring-2 focus-visible:ring-brand/20',
].join(' ');

export type ControlVariants = VariantProps<typeof controlVariants>;
export type SegmentVariants = VariantProps<typeof segmentVariants>;
