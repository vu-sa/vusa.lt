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
    text: 'text-status-info',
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
