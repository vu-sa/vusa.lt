import { tint } from '@/Components/Graphs/ganttColors';

/**
 * The timeline's own palette, in the admin's theme tokens.
 *
 * Ink is the data and amber (`--status-attention`) is what still needs you — an unsaved
 * move. Brand red is never a bar: it is the page's one primary action, and a chart full of
 * it read as forty buttons.
 */
export interface TimelineColors {
  /** Currently held: no end date, or one that has not passed. */
  active: string;
  /** Already ended — present for history, never the thing you are editing. */
  former: string;
  /** Ex-officio: mirrored from a source row, a pale fill under a dashed outline. */
  derived: string;
  derivedStroke: string;
  /** Unsaved, moved by the user. */
  staged: string;
  /** Unsaved, moved *by* a staged source rather than by the user. */
  projected: string;
  /** Cross-tenant representative — an outline, so status stays readable underneath. */
  crossTenantStroke: string;
  /** Cadence bands alternate between these, the way table rows alternate. */
  cadenceBand: [string, string];
  cadenceBandStroke: string;
  /** A term the cadence filter selected. Loud enough to read as the subject of the view. */
  cadenceBandHighlight: string;
  cadenceBandHighlightStroke: string;
  /** Everything the filter left out, pushed back so the selection reads against it. */
  cadenceBandDim: string;
  /** Month zebra. The meetings palette's `zebraOdd` is transparent in both themes. */
  monthBand: string;
  severity: { error: string; warning: string; info: string };
}

export const timelineColors: TimelineColors = {
  active: tint('foreground', 85),
  former: tint('muted-foreground', 40),
  derived: tint('foreground', 21),
  derivedStroke: tint('foreground', 82),
  staged: 'var(--status-attention)',
  projected: tint('status-attention', 42),
  crossTenantStroke: 'var(--cat-4)',
  cadenceBand: [tint('foreground', 6), tint('foreground', 2.5)],
  cadenceBandStroke: tint('foreground', 17),
  cadenceBandHighlight: tint('foreground', 12),
  cadenceBandHighlightStroke: tint('foreground', 68),
  cadenceBandDim: tint('foreground', 1.5),
  monthBand: tint('foreground', 3),
  severity: {
    error: 'var(--status-danger)',
    warning: 'var(--status-attention)',
    info: 'var(--status-neutral)',
  },
};

/** Open-ended, or ending today or later. Matches Dutiable::scopeNotEnded() on the server. */
export function isActivePeriod(endDate: Date | null, today = new Date()): boolean {
  if (endDate === null) return true;

  const cutoff = new Date(today.getFullYear(), today.getMonth(), today.getDate());

  return endDate >= cutoff;
}
