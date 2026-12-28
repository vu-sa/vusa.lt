import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h, nextTick, ref } from 'vue';

import { onPageRefresh, usePullToRefresh } from '../usePullToRefresh';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const canPull = ref(true);
const refreshList = vi.fn();
let pull: ReturnType<typeof usePullToRefresh>;

const Host = defineComponent({
  setup() {
    const root = ref<HTMLElement | null>(null);
    pull = usePullToRefresh(root, () => canPull.value);
    onPageRefresh(refreshList);

    return () =>
      h('div', { ref: root }, [
        h('p', 'Turinys'),
        h('div', { class: 'canvas', style: 'touch-action: none' }),
      ]);
  },
});

let wrapper: ReturnType<typeof mount>;

function touch(type: string, y = 0, x = 0, target = 'p') {
  const event = new Event(type, { bubbles: true, cancelable: true });
  Object.defineProperty(event, 'touches', {
    value: type === 'touchend' ? [] : [{ clientX: x, clientY: y }],
  });
  wrapper.get(target).element.dispatchEvent(event);

  return event;
}

beforeEach(() => {
  canPull.value = true;
  vi.clearAllMocks();
  vi.mocked(router.reload).mockImplementation((options) => options?.onStart?.({} as never));
  wrapper = mount(Host, { attachTo: document.body });
});

afterEach(() => wrapper.unmount());

describe('usePullToRefresh', () => {
  it('reloads the page and its own-source lists after a long enough pull', () => {
    touch('touchstart');
    const move = touch('touchmove', 300);

    expect(move.defaultPrevented).toBe(true);
    expect(pull.progress.value).toBe(1);

    touch('touchend');
    expect(router.reload).toHaveBeenCalledOnce();
    expect(refreshList).toHaveBeenCalledOnce();
    expect(pull.distance.value).toBe(0);
  });

  it('stays ready when the page cancels the reload to save first', () => {
    vi.mocked(router.reload).mockImplementation(() => undefined);
    touch('touchstart');
    touch('touchmove', 300);
    touch('touchend');

    expect(pull.isRefreshing.value).toBe(false);
    expect(refreshList).not.toHaveBeenCalled();
  });

  it('springs back after a short pull', () => {
    touch('touchstart');
    touch('touchmove', 40);
    touch('touchend');

    expect(router.reload).not.toHaveBeenCalled();
    expect(pull.isPulling.value).toBe(false);
  });

  it.each([
    [
      'the page is scrolled down',
      () => {
        wrapper.element.scrollTop = 50;
      },
      'p',
      0,
    ],
    [
      'a form or an open sheet holds the page',
      () => {
        canPull.value = false;
      },
      'p',
      0,
    ],
    ['the finger moves sideways', () => undefined, 'p', 400],
    ['the finger is on something that drags by itself', () => undefined, '.canvas', 0],
  ])('leaves the touch alone when %s', (_, arrange, target, x) => {
    arrange();
    touch('touchstart', 0, 0, target);
    const move = touch('touchmove', 300, x, target);
    touch('touchend', 0, 0, target);

    expect(move.defaultPrevented).toBe(false);
    expect(router.reload).not.toHaveBeenCalled();
  });

  it('forgets a list that has left the page', async () => {
    wrapper.unmount();
    wrapper = mount(Host, { attachTo: document.body });
    await nextTick();
    touch('touchstart');
    touch('touchmove', 300);
    touch('touchend');

    expect(refreshList).toHaveBeenCalledOnce();
  });
});
