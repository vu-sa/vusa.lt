import type { ChartTone } from './types';

export interface ChartToneClasses {
  /** SVG rect fill + border stroke (tinted paper tile). */
  svgTile: string;
  /** SVG text ink inside a tinted tile. */
  svgInk: string;
  /** HTML swatch box (legend + tooltip). */
  swatch: string;
  /** HTML text colour. */
  text: string;
}

/**
 * Shared tinted-paper palette for every ViSAK statistics chart:
 * light surface fill + subtle role/category border + crisp ink, matching UnitSquare.
 */
export const chartTones: Record<ChartTone, ChartToneClasses> = {
  'success': {
    svgTile: 'fill-status-success-surface stroke-status-success-border',
    svgInk: 'fill-status-success',
    swatch: 'bg-status-success-surface border-status-success-border',
    text: 'text-status-success',
  },
  'info': {
    svgTile: 'fill-status-info-surface stroke-status-info-border',
    svgInk: 'fill-status-info',
    swatch: 'bg-status-info-surface border-status-info-border',
    text: 'text-status-info',
  },
  'progress': {
    svgTile: 'fill-status-progress-surface stroke-status-progress-border',
    svgInk: 'fill-status-progress',
    swatch: 'bg-status-progress-surface border-status-progress-border',
    text: 'text-status-progress',
  },
  'attention': {
    svgTile: 'fill-status-attention-surface stroke-status-attention-border',
    svgInk: 'fill-status-attention',
    swatch: 'bg-status-attention-surface border-status-attention-border',
    text: 'text-status-attention',
  },
  'danger': {
    svgTile: 'fill-status-danger-surface stroke-status-danger-border',
    svgInk: 'fill-status-danger',
    swatch: 'bg-status-danger-surface border-status-danger-border',
    text: 'text-status-danger',
  },
  'neutral': {
    svgTile: 'fill-status-neutral-surface stroke-status-neutral-border',
    svgInk: 'fill-status-neutral',
    swatch: 'bg-status-neutral-surface border-status-neutral-border',
    text: 'text-status-neutral',
  },
  'cat-1': {
    svgTile: 'fill-[var(--cat-1-surface)] stroke-[color-mix(in_oklab,var(--cat-1)_40%,transparent)]',
    svgInk: 'fill-[var(--cat-1)]',
    swatch: 'bg-[var(--cat-1-surface)] border-[color-mix(in_oklab,var(--cat-1)_40%,transparent)]',
    text: 'text-[var(--cat-1)]',
  },
  'cat-2': {
    svgTile: 'fill-[var(--cat-2-surface)] stroke-[color-mix(in_oklab,var(--cat-2)_40%,transparent)]',
    svgInk: 'fill-[var(--cat-2)]',
    swatch: 'bg-[var(--cat-2-surface)] border-[color-mix(in_oklab,var(--cat-2)_40%,transparent)]',
    text: 'text-[var(--cat-2)]',
  },
  'cat-3': {
    svgTile: 'fill-[var(--cat-3-surface)] stroke-[color-mix(in_oklab,var(--cat-3)_40%,transparent)]',
    svgInk: 'fill-[var(--cat-3)]',
    swatch: 'bg-[var(--cat-3-surface)] border-[color-mix(in_oklab,var(--cat-3)_40%,transparent)]',
    text: 'text-[var(--cat-3)]',
  },
  'cat-4': {
    svgTile: 'fill-[var(--cat-4-surface)] stroke-[color-mix(in_oklab,var(--cat-4)_40%,transparent)]',
    svgInk: 'fill-[var(--cat-4)]',
    swatch: 'bg-[var(--cat-4-surface)] border-[color-mix(in_oklab,var(--cat-4)_40%,transparent)]',
    text: 'text-[var(--cat-4)]',
  },
  'cat-6': {
    svgTile: 'fill-[var(--cat-6-surface)] stroke-[color-mix(in_oklab,var(--cat-6)_40%,transparent)]',
    svgInk: 'fill-[var(--cat-6)]',
    swatch: 'bg-[var(--cat-6-surface)] border-[color-mix(in_oklab,var(--cat-6)_40%,transparent)]',
    text: 'text-[var(--cat-6)]',
  },
};
