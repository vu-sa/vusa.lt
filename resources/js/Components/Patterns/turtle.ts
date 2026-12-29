/** What the empty-state turtle does when left alone. */
export type TurtleMood = 'awake' | 'asleep' | 'lounging' | 'basking';

/** `pausing`: standing awake between the other two. */
export type TurtleErrand = 'walking' | 'eating' | 'pausing';

/** The dark theme lays it down: asleep, or lounging with its eyes closed while the radio plays. Its lamp wins. */
export function turtleMood({
  lampOn,
  dark,
  listening,
}: {
  lampOn: boolean;
  dark: boolean;
  listening: boolean;
}): TurtleMood {
  if (lampOn) return 'basking';
  if (!dark) return 'awake';
  return listening ? 'lounging' : 'asleep';
}
