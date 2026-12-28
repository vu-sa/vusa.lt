/** What the empty-state turtle does when left alone. */
export type TurtleMood = 'awake' | 'yawning' | 'drowsy' | 'asleep' | 'basking';

/** `pausing`: standing awake between the other two. */
export type TurtleErrand = 'walking' | 'eating' | 'pausing';

/** Its lamp wins over the dark, and the dark over the hour. */
export function turtleMood({
  lampOn,
  dark,
  hour,
}: {
  lampOn: boolean;
  dark: boolean;
  hour: number;
}): TurtleMood {
  if (lampOn) return 'basking';
  if (dark) return 'asleep';
  if (hour >= 22 || hour < 6) return 'drowsy';
  return hour < 9 ? 'yawning' : 'awake';
}
