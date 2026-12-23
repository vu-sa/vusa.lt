import type { CollectionColumn } from './types';

/** What a column without a `w-*` class needs to stay readable; it also takes any width left over. */
const FLEXIBLE_COLUMN_REM = 18;
export const SELECT_COLUMN_REM = 3;

/** `w-44` → 11. Fixed-layout columns state their width as a numeric Tailwind class. */
export function columnWidthRem(classes?: string): number {
  const step = classes?.match(/(?:^|\s)w-(\d+(?:\.\d+)?)(?=\s|$)/)?.[1];

  return step === undefined ? FLEXIBLE_COLUMN_REM : Number(step) / 4;
}

/** The width below which a fixed-layout table scrolls instead of squeezing its visible columns. */
export function tableMinWidth(columns: readonly CollectionColumn[], options: { selectable?: boolean; actionsWidth?: string } = {}): string {
  const rem = columns.reduce((total, column) => total + columnWidthRem(column.class), options.selectable ? SELECT_COLUMN_REM : 0);

  return options.actionsWidth ? `calc(${rem}rem + ${options.actionsWidth})` : `${rem}rem`;
}
