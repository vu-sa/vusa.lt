import { router } from '@inertiajs/vue3';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope } from 'vue';

import { useSaveBeforeLeaving, type PendingEditor } from '../useSaveBeforeLeaving';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const scopes: Array<ReturnType<typeof effectScope>> = [];
afterEach(() => {
  scopes.splice(0).forEach((scope) => scope.stop());
  vi.clearAllMocks();
});

const setup = (editors: PendingEditor[]) => {
  const scope = effectScope();
  scopes.push(scope);
  const guard = scope.run(() => useSaveBeforeLeaving(() => editors))!;
  const go = (visit: Record<string, unknown> = {}) => {
    const event = {
      detail: {
        visit: {
          method: 'get',
          url: new URL('https://www.vusa.test/mano'),
          only: [],
          except: [],
          ...visit,
        },
      },
      preventDefault: vi.fn(),
    };
    (router as unknown as { __triggerBefore: (event: unknown) => void }).__triggerBefore(event);
    return event.preventDefault;
  };

  return { ...guard, go, unmount: () => scope.stop() };
};

const editor = (accepts: boolean) => {
  let pending = true;
  const saveThen = vi.fn((saved: () => void, failed?: () => void) => {
    pending = !accepts;
    if (accepts) saved();
    else failed?.();
  });

  return { hasPending: () => pending, saveThen, sendNow: vi.fn() };
};

describe('useSaveBeforeLeaving', () => {
  it('saves every editor in turn and then goes on', () => {
    const editors = [editor(true), editor(true)];
    const { go } = setup(editors);

    expect(go()).toHaveBeenCalled();
    editors.forEach(({ saveThen }) => expect(saveThen).toHaveBeenCalledOnce());
    expect(router.visit).toHaveBeenCalledWith('https://www.vusa.test/mano', expect.anything());
  });

  it('asks when a save is refused, and leaves without it only then', () => {
    const { go, blocked, leave } = setup([editor(false)]);
    go();
    expect(blocked.value).toBe(true);
    expect(router.visit).not.toHaveBeenCalled();

    leave();
    expect(router.visit).toHaveBeenCalledOnce();
  });

  it('sends what is unsaved when Back takes the page away, but not what the person chose to leave', () => {
    const [kept, dropped] = [editor(true), editor(false)];
    setup([kept]).unmount();
    expect(kept.sendNow).toHaveBeenCalledOnce();

    const { go, leave, unmount } = setup([dropped]);
    go();
    leave();
    unmount();
    expect(dropped.sendNow).not.toHaveBeenCalled();
  });

  it('guards the page again when leaving without saving did not work', () => {
    vi.useFakeTimers();
    const { go, leave } = setup([editor(false)]);
    go();
    leave();
    vi.mocked(router.visit).mock.calls[0]![1]!.onFinish!({} as never);
    vi.runAllTimers();
    vi.useRealTimers();

    expect(go()).toHaveBeenCalled();
  });

  it('lets saves, partial reloads and prefetches through', () => {
    const { go } = setup([editor(true)]);

    [{ method: 'patch' }, { only: ['meeting'] }, { prefetch: true }].forEach((visit) =>
      expect(go(visit)).not.toHaveBeenCalled(),
    );
  });

  it('warns before the tab closes only while something is unsaved', () => {
    const editors: PendingEditor[] = [];
    setup(editors);
    const closing = () => {
      const event = new Event('beforeunload', { cancelable: true });
      window.dispatchEvent(event);
      return event.defaultPrevented;
    };

    expect(closing()).toBe(false);
    editors.push(editor(true));
    expect(closing()).toBe(true);
  });
});
