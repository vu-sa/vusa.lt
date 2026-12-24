import type { VariantProps } from 'class-variance-authority';
import { cva } from 'class-variance-authority';

export const badgeVariants = cva(
  'inline-flex items-center gap-1 rounded-sm border font-(--action-weight) transition-colors focus:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/40',
  {
    variants: {
      variant: {
        default: 'border-transparent bg-primary text-primary-foreground',
        secondary: 'border-border bg-secondary text-secondary-foreground',
        destructive: 'border-status-danger-border bg-status-danger-surface text-status-danger',
        outline: 'border-border text-foreground',
        success: 'border-status-success-border bg-status-success-surface text-status-success',
        warning: 'border-status-attention-border bg-status-attention-surface text-status-attention',
        // Content-authored colours (navigation link badges); solid, since a tint means a status.
        rose: 'border-transparent bg-status-danger text-background',
        emerald: 'border-transparent bg-cat-8 text-background',
        amber: 'border-transparent bg-cat-7 text-background',
        sky: 'border-transparent bg-cat-2 text-background',
        zinc: 'border-transparent bg-muted-foreground text-background',
      },
      size: {
        default: 'px-2 py-0.5 text-[11px]',
        tiny: 'px-1.5 py-0 text-[11px]',
      },
      voice: {
        brand: 'uppercase tracking-wide',
        sentence: 'normal-case tracking-normal',
      },
    },
    defaultVariants: {
      variant: 'default',
      size: 'default',
      voice: 'sentence',
    },
  },
);

export type BadgeVariants = VariantProps<typeof badgeVariants>;
