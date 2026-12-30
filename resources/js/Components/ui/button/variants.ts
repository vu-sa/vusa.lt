import type { VariantProps } from 'class-variance-authority';
import { cva } from 'class-variance-authority';

/**
 * One button for both surfaces. Colour comes only from tokens, so the same variant is VU SA red
 * on the light canvas and amber on near-black, admin and public alike.
 *
 * `voice` carries the type: brand actions are uppercase, links are plain, and other actions
 * default to sentence case. Public callers that need uppercase opt into `brand` explicitly.
 * `plain` is for calendar cells. `size` alone sets the height, so neighbours of one size always line up.
 */
const buttonVariantClasses = cva(
  "inline-flex shrink-0 items-center justify-center gap-2 rounded-md whitespace-nowrap transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/40 disabled:pointer-events-none disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4 data-loading:[&>svg:first-of-type]:u-pending-icon",
  {
    variants: {
      variant: {
        default:
          'bg-primary text-primary-foreground hover:bg-[color-mix(in_oklab,var(--primary)_var(--button-hover-mix),var(--button-fill-tint))] active:bg-[color-mix(in_oklab,var(--primary)_var(--button-active-mix),var(--button-fill-tint))]',
        brand:
          'bg-brand-fill text-brand-foreground hover:bg-[color-mix(in_oklab,var(--brand-fill)_var(--button-hover-mix),var(--button-fill-tint))] focus-visible:ring-brand/30 active:bg-[color-mix(in_oklab,var(--brand-fill)_var(--button-active-mix),var(--button-fill-tint))]',
        outline: 'border u-control text-foreground',
        // A picker's trigger: a button that reads as the field it fills.
        field:
          'border border-border bg-field text-foreground transition-[color,background-color,border-color,box-shadow] hover:border-foreground/30 focus-visible:border-brand focus-visible:ring-2 focus-visible:ring-brand/20 disabled:u-field-disabled disabled:opacity-100 data-[state=open]:border-brand data-[state=open]:ring-2 data-[state=open]:ring-brand/20',
        secondary:
          'u-tag text-secondary-foreground hover:bg-[color-mix(in_oklab,var(--tag-fill)_var(--button-hover-mix),var(--button-fill-tint))] active:bg-[color-mix(in_oklab,var(--tag-fill)_var(--button-active-mix),var(--button-fill-tint))]',
        // A translucent ink tint, not an opaque paper fill, so hover sits naturally on white paper and tinted skies alike.
        ghost:
          'text-foreground hover:bg-foreground/[0.07] hover:backdrop-blur-sm active:bg-foreground/[0.12] aria-expanded:bg-foreground/[0.07] aria-expanded:backdrop-blur-sm',
        link: 'text-brand underline-offset-4 hover:underline',
        destructive:
          'bg-destructive text-white hover:bg-[color-mix(in_oklab,var(--destructive)_var(--button-hover-mix),var(--button-fill-tint))] focus-visible:ring-destructive/30 active:bg-[color-mix(in_oklab,var(--destructive)_var(--button-active-mix),var(--button-fill-tint))]',
        // An irreversible action that should not shout until pointed at (form danger zones).
        'destructive-outline':
          'border border-destructive/40 bg-transparent text-destructive hover:border-destructive hover:bg-destructive hover:text-white focus-visible:ring-destructive/30',
        success:
          'border border-status-success-border bg-status-success-surface text-status-success hover:border-status-success',
        warning:
          'border border-status-attention-border bg-status-attention-surface text-status-attention hover:border-status-attention',
        // Fixed-dark grounds (hero scrim, ink panels), where light-mode `--foreground` is near-black.
        'brand-outline-on-dark':
          'border border-white/25 bg-transparent text-white hover:border-brand hover:text-brand',
      },
      voice: {
        brand: 'font-(--label-weight) tracking-wide uppercase',
        sentence: 'font-(--label-weight) tracking-normal normal-case',
        plain: 'font-medium normal-case',
      },
      // `xs` and `sm` widen on touch through a variable, so a caller's own `px-*` or `p-0` still wins.
      size: {
        default: 'h-10 px-4 text-xs pointer-coarse:min-h-11',
        xs: 'h-8 gap-1.5 px-(--button-px) text-xs [--button-px:--spacing(2.5)] pointer-coarse:min-h-11 pointer-coarse:text-sm pointer-coarse:[--button-px:--spacing(3.5)]',
        sm: 'h-9 gap-1.5 px-(--button-px) text-xs [--button-px:--spacing(3)] pointer-coarse:min-h-11 pointer-coarse:text-sm pointer-coarse:[--button-px:--spacing(3.5)]',
        lg: 'h-12 px-5 text-sm',
        icon: 'size-9 pointer-coarse:size-11',
        'icon-xs': 'size-6',
        'icon-sm': 'size-8 pointer-coarse:size-11',
        'icon-lg': 'size-10 pointer-coarse:size-11',
        'icon-touch': 'size-11',
      },
    },
    compoundVariants: [
      // Grows past 40px only when a label wraps (e.g. two-column grids on phones).
      {
        voice: 'sentence',
        size: 'default',
        class: 'h-auto min-h-10 py-2 text-sm pointer-coarse:min-h-11',
      },
      { voice: 'brand', size: 'default', class: 'pointer-coarse:text-sm' },
      // 12px reads as too small for the box; uppercase brand labels fill it already.
      { voice: ['sentence', 'plain'], size: 'sm', class: 'text-[13px]' },
      { variant: 'link', class: 'h-auto px-0' },
      {
        variant: 'field',
        size: 'default',
        class: 'h-10 justify-between px-3.5 text-base font-normal sm:text-sm',
      },
    ],
    defaultVariants: {
      variant: 'default',
      voice: 'sentence',
      size: 'default',
    },
  },
);

export type ButtonVariants = VariantProps<typeof buttonVariantClasses>;

export function buttonVariants(options: ButtonVariants = {}): string {
  let defaultVoice: ButtonVariants['voice'] = 'sentence';
  if (options.variant === 'brand') {
    defaultVoice = 'brand';
  } else if (options.variant === 'link' || options.variant === 'field') {
    defaultVoice = 'plain';
  }

  return buttonVariantClasses({
    ...options,
    voice: options.voice ?? defaultVoice,
  });
}
