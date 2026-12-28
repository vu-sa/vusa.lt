import { describe, expect, it } from 'vite-plus/test';

import { turtleMood } from '../turtle';

describe('turtleMood', () => {
  it.each([
    [{ lampOn: true, dark: true, hour: 23 }, 'basking'],
    [{ lampOn: false, dark: true, hour: 12 }, 'asleep'],
    [{ lampOn: false, dark: false, hour: 22 }, 'drowsy'],
    [{ lampOn: false, dark: false, hour: 5 }, 'drowsy'],
    [{ lampOn: false, dark: false, hour: 6 }, 'yawning'],
    [{ lampOn: false, dark: false, hour: 9 }, 'awake'],
  ] as const)('%o → %s', (circumstances, mood) => {
    expect(turtleMood(circumstances)).toBe(mood);
  });
});
