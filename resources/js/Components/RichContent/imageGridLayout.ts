import type { ImageGrid } from '@/Types/contentParts';

type Colspan = ImageGrid['json_content'][number]['colspan'];

/** From this many 1/3 photos in a run, phones pair them up: one per row would be an endless scroll. */
const THIRDS_TO_PAIR = 4;

/** Phone width of every photo: halves and long runs of thirds sit two per row, an odd last one fills its row. */
export function phoneSpans(colspans: Colspan[]): ('full' | 'half')[] {
  const spans: ('full' | 'half')[] = [];

  while (spans.length < colspans.length) {
    const start = spans.length;
    const colspan = colspans[start];
    let end = start;
    while (end < colspans.length && colspans[end] === colspan) end++;

    const length = end - start;
    const pairs =
      colspan === 'col-span-3' || (colspan === 'col-span-2' && length >= THIRDS_TO_PAIR);
    for (let offset = 0; offset < length; offset++) {
      const isOddLast = length % 2 === 1 && offset === length - 1;
      spans.push(pairs && !isOddLast ? 'half' : 'full');
    }
  }

  return spans;
}
