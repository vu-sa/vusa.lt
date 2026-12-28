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
