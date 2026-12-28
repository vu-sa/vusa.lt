import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import SeasonTree from '../SeasonTree.vue';

function mountTree(sway = true) {
  const wrapper = mount(SeasonTree, { props: { label: 'Eglutė', sway } });
  vi.spyOn(wrapper.find('svg').element, 'getBoundingClientRect').mockReturnValue({
    left: 0,
    top: 0,
    width: 100,
    height: 120,
    right: 100,
    bottom: 120,
    x: 0,
    y: 0,
    toJSON: () => ({}),
  } as DOMRect);

  return wrapper;
}

const rotation = (wrapper: ReturnType<typeof mountTree>) =>
  (wrapper.vm as unknown as { rotation: number }).rotation;

describe('SeasonTree sway', () => {
  beforeEach(() => {
    vi.useFakeTimers();
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('turns toward a hovering mouse', async () => {
    const wrapper = mountTree();

    await wrapper
      .find('svg')
      .trigger('pointermove', { pointerType: 'mouse', buttons: 0, clientX: 100 });
    vi.advanceTimersByTime(500);

    expect(rotation(wrapper)).toBeGreaterThan(0);
  });

  it.each([
    ['a touch', { pointerType: 'touch', buttons: 1 }],
    ['a pen', { pointerType: 'pen', buttons: 0 }],
    ['a mouse drag', { pointerType: 'mouse', buttons: 1 }],
  ])('stays still under %s, so a pan or pinch does not redraw the tree', async (_, pointer) => {
    const wrapper = mountTree();

    await wrapper.find('svg').trigger('pointermove', { ...pointer, clientX: 100 });
    vi.advanceTimersByTime(500);

    expect(rotation(wrapper)).toBe(0);
  });

  it('stays still without sway', async () => {
    const wrapper = mountTree(false);

    await wrapper
      .find('svg')
      .trigger('pointermove', { pointerType: 'mouse', buttons: 0, clientX: 100 });
    vi.advanceTimersByTime(500);

    expect(rotation(wrapper)).toBe(0);
  });
});
