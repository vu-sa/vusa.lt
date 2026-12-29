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
