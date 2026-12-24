import type { StatusRole } from '@/Constants/statuses';

import type { ChartTone } from './types';

export interface ChartToneClasses {
  /** SVG rect fill + border stroke (solid mark). */
  svgTile: string;
  /** SVG text ink inside a mark. */
  svgInk: string;
  /** HTML swatch box (legend + tooltip). */
  swatch: string;
  /** HTML text colour. */
  text: string;
}

/** The one colour source for statistics charts. Neutral stays pale: it says "nothing known", not a result. */
export const chartTones: Record<ChartTone, ChartToneClasses> = {
  'success': {
    svgTile: 'fill-plot-good stroke-plot-good',
    svgInk: 'fill-plot-good-ink',
    swatch: 'bg-plot-good border-plot-good',
    text: 'text-status-success',
  },
  'info': {
    svgTile: 'fill-plot-b stroke-plot-b',
    svgInk: 'fill-plot-b-ink',
    swatch: 'bg-plot-b border-plot-b',
    text: 'text-status-progress',
  },
  'progress': {
    svgTile: 'fill-plot-a stroke-plot-a',
    svgInk: 'fill-plot-a-ink',
    swatch: 'bg-plot-a border-plot-a',
    text: 'text-status-progress',
  },
  'attention': {
    svgTile: 'fill-plot-mid stroke-plot-mid',
    svgInk: 'fill-plot-mid-ink',
    swatch: 'bg-plot-mid border-plot-mid',
    text: 'text-status-attention',
  },
  'danger': {
    svgTile: 'fill-plot-bad stroke-plot-bad',
    svgInk: 'fill-plot-bad-ink',
    swatch: 'bg-plot-bad border-plot-bad',
    text: 'text-status-danger',
  },
  'neutral': {
    svgTile: 'fill-secondary stroke-muted-foreground/50',
    svgInk: 'fill-foreground',
    swatch: 'bg-secondary border-muted-foreground/50',
    text: 'text-muted-foreground',
  },
  'cat-1': {
    svgTile: 'fill-plot-a stroke-plot-a',
    svgInk: 'fill-plot-a-ink',
    swatch: 'bg-plot-a border-plot-a',
    text: 'text-foreground',
  },
  'cat-2': {
    svgTile: 'fill-plot-b stroke-plot-b',
    svgInk: 'fill-plot-b-ink',
    swatch: 'bg-plot-b border-plot-b',
    text: 'text-foreground',
  },
  'cat-3': {
    svgTile: 'fill-plot-c stroke-plot-c',
    svgInk: 'fill-plot-c-ink',
    swatch: 'bg-plot-c border-plot-c',
    text: 'text-foreground',
  },
  'cat-4': {
    svgTile: 'fill-plot-d stroke-plot-d',
    svgInk: 'fill-plot-d-ink',
    swatch: 'bg-plot-d border-plot-d',
    text: 'text-foreground',
  },
  'cat-6': {
    svgTile: 'fill-plot-e stroke-plot-e',
    svgInk: 'fill-plot-e-ink',
    swatch: 'bg-plot-e border-plot-e',
    text: 'text-foreground',
  },
};

const tinted = (role: StatusRole, classes: Omit<ChartToneClasses, 'text'>): ChartToneClasses => ({ ...classes, text: chartTones[role].text });

/** An institution's activity status in the colours of its own page: a tint, a border and coloured ink. `info` is violet here too. */
export const statusTones: Record<StatusRole, ChartToneClasses> = {
  success: tinted('success', { svgTile: 'fill-status-success-surface stroke-status-success/60', svgInk: 'fill-status-success', swatch: 'bg-status-success-surface border-status-success/60' }),
  info: tinted('progress', { svgTile: 'fill-status-progress-surface stroke-status-progress/60', svgInk: 'fill-status-progress', swatch: 'bg-status-progress-surface border-status-progress/60' }),
  progress: tinted('progress', { svgTile: 'fill-status-progress-surface stroke-status-progress/60', svgInk: 'fill-status-progress', swatch: 'bg-status-progress-surface border-status-progress/60' }),
  attention: tinted('attention', { svgTile: 'fill-status-attention-surface stroke-status-attention/60', svgInk: 'fill-status-attention', swatch: 'bg-status-attention-surface border-status-attention/60' }),
  danger: tinted('danger', { svgTile: 'fill-status-danger-surface stroke-status-danger/60', svgInk: 'fill-status-danger', swatch: 'bg-status-danger-surface border-status-danger/60' }),
  neutral: chartTones.neutral,
};
