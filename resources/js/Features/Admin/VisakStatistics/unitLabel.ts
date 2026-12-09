/** "VU SA CHGF" → "CHGF": every row carries the prefix, so in a chart it is noise; the central unit keeps its name. */
export function unitLabel(shortname: string): string {
  return shortname.replace(/^VU S[AR]\s+(?=\S)/, '');
}
