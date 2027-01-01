export function share(count: number, of: number): number {
  return of > 0 ? (count / of) * 100 : 0;
}

export function formatShare(count: number, of: number): string {
  return `${Math.round(share(count, of))} %`;
}

export function formatNumber(value: number | null, locale: string): string {
  return value === null ? '–' : value.toLocaleString(locale, { maximumFractionDigits: 2 });
}
