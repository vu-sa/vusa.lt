import type { VariantProps } from 'class-variance-authority';
import { cva } from 'class-variance-authority';

/**
 * One button for both surfaces. Colour comes only from tokens, so the same variant is VU SA red
 * on the light canvas and amber on near-black, admin and public alike.
 *
 * `voice` carries the type: brand actions are uppercase, links are plain, and other actions
 * default to sentence case. Public callers that need uppercase opt into `brand` explicitly.
 * `sentence` brings its own 40px height at the default size; `plain` is for calendar cells.
 */
const buttonVariantClasses = cva(
  'inline-flex items-center justify-center gap-2 rounded-md whitespace-nowrap transition-colors disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*=\'size-\'])]:size-4 shrink-0 [&_svg]:shrink-0 data-loading:[&>svg:first-of-type]:u-pending-icon outline-none focus-visible:ring-[3px] focus-visible:ring-ring/40 aria-invalid:border-destructive aria-invalid:ring-destructive/20',
  {
    variants: {
      variant: {
        'default': 'bg-primary text-primary-foreground hover:bg-[color-mix(in_oklab,var(--primary)_var(--button-hover-mix),var(--button-fill-tint))] active:bg-[color-mix(in_oklab,var(--primary)_var(--button-active-mix),var(--button-fill-tint))]',
        'brand': 'bg-brand-fill text-brand-foreground hover:bg-[color-mix(in_oklab,var(--brand-fill)_var(--button-hover-mix),var(--button-fill-tint))] active:bg-[color-mix(in_oklab,var(--brand-fill)_var(--button-active-mix),var(--button-fill-tint))] focus-visible:ring-brand/30',
        'outline': 'border border-(--button-outline-border) bg-(--button-outline-fill) text-foreground hover:border-(--button-outline-hover-border) hover:bg-(--button-outline-hover-fill) hover:text-(--button-outline-hover-text) aria-expanded:border-(--button-outline-hover-border) aria-expanded:bg-(--button-outline-hover-fill) aria-expanded:text-(--button-outline-hover-text) active:bg-(--button-outline-active-fill) [[data-surface=admin]_&]:backdrop-blur-sm',
        // A picker's trigger: a button that reads as the field it fills.
        'field': 'border border-border bg-field text-foreground hover:border-foreground/30 focus-visible:border-brand focus-visible:ring-2 focus-visible:ring-brand/20',
        'secondary': 'bg-secondary text-secondary-foreground hover:bg-[color-mix(in_oklab,var(--secondary)_var(--button-hover-mix),var(--button-fill-tint))] active:bg-[color-mix(in_oklab,var(--secondary)_var(--button-active-mix),var(--button-fill-tint))]',
        // A translucent ink tint, not an opaque paper fill, so hover sits naturally on white paper and tinted skies alike.
        'ghost': 'text-foreground hover:bg-foreground/[0.07] hover:backdrop-blur-sm active:bg-foreground/[0.12] aria-expanded:bg-foreground/[0.07] aria-expanded:backdrop-blur-sm',
        'link': 'h-auto px-0 text-brand underline-offset-4 hover:underline',
        'destructive': 'bg-destructive text-white hover:bg-[color-mix(in_oklab,var(--destructive)_var(--button-hover-mix),var(--button-fill-tint))] active:bg-[color-mix(in_oklab,var(--destructive)_var(--button-active-mix),var(--button-fill-tint))] focus-visible:ring-destructive/30',
        // An irreversible action that should not shout until pointed at (form danger zones).
        'destructive-outline': 'border border-destructive/40 bg-transparent text-destructive hover:border-destructive hover:bg-destructive hover:text-white focus-visible:ring-destructive/30',
        'success': 'border border-status-success-border bg-status-success-surface text-status-success hover:border-status-success',
        'warning': 'border border-status-attention-border bg-status-attention-surface text-status-attention hover:border-status-attention',
        // Fixed-dark grounds (hero scrim, ink panels), where light-mode `--foreground` is near-black.
        'brand-outline-on-dark': 'border border-white/25 bg-transparent text-white hover:border-brand hover:text-brand',
      },
      voice: {
        brand: 'font-(--action-weight) uppercase tracking-wide',
        sentence: 'font-(--action-weight) normal-case tracking-normal',
        plain: 'font-medium normal-case',
      },
      size: {
        'default': 'h-11 px-4 text-xs',
        'xs': 'h-8 gap-1.5 px-2.5 text-xs',
        'sm': 'h-9 gap-1.5 px-3 text-xs pointer-coarse:min-h-11',
        'lg': 'h-12 px-5 text-sm',
        'icon': 'size-9 pointer-coarse:size-11',
        'icon-xs': 'size-6',
        'icon-sm': 'size-8 pointer-coarse:size-11',
        'icon-lg': 'size-11',
      },
    },
    compoundVariants: [
      // Grows past 40px only when a label wraps (e.g. two-column grids on phones).
      { voice: 'sentence', size: 'default', class: 'h-auto min-h-10 py-2 text-sm pointer-coarse:min-h-11' },
      { variant: 'field', size: 'default', class: 'h-11 justify-between px-3.5 text-sm font-normal' },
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
  }
  else if (options.variant === 'link' || options.variant === 'field') {
    defaultVoice = 'plain';
  }

  return buttonVariantClasses({
    ...options,
    voice: options.voice ?? defaultVoice,
  });
}
