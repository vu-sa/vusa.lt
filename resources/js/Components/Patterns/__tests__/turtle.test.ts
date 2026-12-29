import { describe, expect, it } from 'vite-plus/test';

import { turtleMood } from '../turtle';

describe('turtleMood', () => {
  it.each([
    [{ lampOn: false, dark: false, listening: false }, 'awake'],
    [{ lampOn: false, dark: true, listening: false }, 'asleep'],
    [{ lampOn: false, dark: true, listening: true }, 'lounging'],
    [{ lampOn: false, dark: false, listening: true }, 'awake'],
    [{ lampOn: true, dark: true, listening: false }, 'basking'],
    [{ lampOn: true, dark: true, listening: true }, 'basking'],
  ] as const)('%o → %s', (circumstances, mood) => {
    expect(turtleMood(circumstances)).toBe(mood);
  });
});

describe('turtleMood in quiet mode', () => {
  it('closes its eyes standing in the light theme and keeps lying down in the dark one', () => {
    const quiet = { lampOn: false, listening: true, quiet: true };
    expect(turtleMood({ ...quiet, dark: false })).toBe('basking');
    expect(turtleMood({ ...quiet, dark: true })).toBe('lounging');
  });
});
