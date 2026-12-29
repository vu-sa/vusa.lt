import { afterEach, expect, it, vi } from 'vite-plus/test';

import { openStartFmFrom } from '../startFmHandoff';

afterEach(() => {
  Reflect.deleteProperty(document, 'startViewTransition');
});

it('just opens the player without View Transitions', () => {
  const open = vi.fn();
  openStartFmFrom(document.createElement('li'), open);
  expect(open).toHaveBeenCalledOnce();
});

it('swaps the toast for the player inside one transition', async () => {
  const toast = document.createElement('li');
  const open = vi.fn(() => expect(toast.style.display).toBe('none'));
  const start = vi.fn((update: () => Promise<void>) => {
    expect(open).not.toHaveBeenCalled();
    expect(document.documentElement.classList).toContain('start-fm-handoff');
    return { ready: Promise.resolve(), finished: update() };
  });
  Object.assign(document, { startViewTransition: start });

  openStartFmFrom(toast, open);
  expect(start).toHaveBeenCalledOnce();
  await vi.waitFor(() =>
    expect(document.documentElement.classList).not.toContain('start-fm-handoff'),
  );
  expect(open).toHaveBeenCalledOnce();
});
