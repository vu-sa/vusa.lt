/** What the empty-state turtle does when left alone. */
export type TurtleMood = 'awake' | 'asleep' | 'lounging' | 'basking';

/** `pausing`: standing awake between the other two. */
export type TurtleErrand = 'walking' | 'eating' | 'pausing';

/**
 * The dark theme lays it down: asleep, or lounging with its eyes closed while the radio plays. Its lamp wins.
 * In quiet mode it closes its eyes in the light theme too, standing as it does under the lamp.
 */
export function turtleMood({
  lampOn,
  dark,
  listening,
  quiet = false,
}: {
  lampOn: boolean;
  dark: boolean;
  listening: boolean;
  quiet?: boolean;
}): TurtleMood {
  if (lampOn) return 'basking';
  if (!dark) return quiet ? 'basking' : 'awake';
  return listening ? 'lounging' : 'asleep';
}
