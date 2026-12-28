/** good, mid and bad judge; a–e only tell parts apart. The colours are the `--plot-*` tokens. */
export type PlotTone = 'good' | 'mid' | 'bad' | 'a' | 'b' | 'c' | 'd' | 'e';

/** `open` is "not known" or "nobody yet": drawn hollow, never in a colour. */
export type MarkState = 'good' | 'mid' | 'bad' | 'open';

/** A state somebody actually chose. */
export type PlotState = Exclude<MarkState, 'open'>;

export const plotStyle = (tone: PlotTone) => ({
  fill: `var(--plot-${tone})`,
  stroke: `var(--plot-${tone})`,
});
