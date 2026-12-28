/** Whole percentages that always add up to a hundred (largest remainder). */
export function wholeShares(values: number[]): number[] {
  const total = values.reduce((all, value) => all + value, 0);
  if (total === 0) return values.map(() => 0);

  const exact = values.map((value) => (value / total) * 100);
  const shares = exact.map(Math.floor);
  const missing = 100 - shares.reduce((all, share) => all + share, 0);
  exact
    .map((value, index) => ({ index, rest: value % 1 }))
    .sort((a, b) => b.rest - a.rest)
    .slice(0, missing)
    .forEach(({ index }) => {
      shares[index]! += 1;
    });

  return shares;
}
