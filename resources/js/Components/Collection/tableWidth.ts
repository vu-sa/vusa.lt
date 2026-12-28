import type { CollectionColumn } from './types';

/** What a column without a `w-*` class needs to stay readable; it also takes any width left over. */
const FLEXIBLE_COLUMN_REM = 18;
export const SELECT_COLUMN_REM = 3;
export const MIN_COLUMN_WIDTH = 64;

export function fixedColumnWidthRem(classes?: string): number | undefined {
  const step = classes?.match(/(?:^|\s)w-(\d+(?:\.\d+)?)(?=\s|$)/)?.[1];

  return step === undefined ? undefined : Number(step) / 4;
}

export function columnWidthRem(classes?: string): number {
  return fixedColumnWidthRem(classes) ?? FLEXIBLE_COLUMN_REM;
}

/** The width below which a fixed-layout table scrolls instead of squeezing its visible columns. */
export function tableMinWidth(
  columns: readonly CollectionColumn[],
  options: { selectable?: boolean; actionsWidth?: string; widths?: Record<string, number> } = {},
): string {
  let rem = options.selectable ? SELECT_COLUMN_REM : 0;
  let pixels = 0;
  for (const column of columns) {
    const width = options.widths?.[column.key];
    if (width === undefined) {
      rem += columnWidthRem(column.class);
    } else {
      pixels += width;
    }
  }

  const base = `${rem}rem`;
  const parts = [
    base,
    ...(pixels ? [`${pixels}px`] : []),
    ...(options.actionsWidth ? [options.actionsWidth] : []),
  ];
  return parts.length === 1 ? base : `calc(${parts.join(' + ')})`;
}

export interface MeasuredColumn {
  id: string;
  width: number;
  /** The width its class gives it, below which it gives nothing back. */
  natural: number;
}

/** Splits a whole number of pixels in proportion to the weights, losing none to rounding. */
function split(total: number, weights: number[]): number[] {
  const sum = weights.reduce((a, b) => a + b, 0);
  let passed = 0;
  let given = 0;

  return weights.map((weight) => {
    passed += weight;
    const share = Math.round((total * passed) / sum) - given;
    given += share;
    return share;
  });
}

/**
 * Every column's width once `id` is set to `width`. The columns after it take the space it frees in
 * `available` and give back what they have above their natural width before the table scrolls, so the
 * dragged edge follows the pointer. For the last column those before it do.
 */
export function rebalancedWidths(
  start: readonly MeasuredColumn[],
  id: string,
  width: number,
  available: number,
): Record<string, number> {
  const index = start.findIndex((column) => column.id === id);
  const next = Object.fromEntries(start.map((column) => [column.id, Math.round(column.width)]));
  next[id] = Math.max(MIN_COLUMN_WIDTH, Math.round(width));

  const after = start.slice(index + 1);
  const others = after.length > 0 ? after : start.slice(0, index);
  const used = Object.values(next).reduce((sum, value) => sum + value, 0);
  const spare = Math.floor(available) - used;
  const weights = others.map((column) =>
    spare > 0 ? column.width : Math.max(0, next[column.id]! - column.natural),
  );
  const room = weights.reduce((sum, weight) => sum + weight, 0);
  // Widening gives way only as far as this column grew, so a table that already scrolls stays as it is.
  const grown = Math.max(0, next[id] - Math.round(start[index]?.width ?? 0));
  const change = spare > 0 ? spare : -Math.min(-spare, room, grown);
  if (change === 0 || room === 0) return next;

  split(change, weights).forEach((share, position) => {
    next[others[position]!.id]! += share;
  });

  return next;
}
