import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import TurtleMascot from '../TurtleMascot.vue';

describe('TurtleMascot', () => {
  beforeEach(() => vi.useFakeTimers());
  afterEach(() => vi.useRealTimers());

  it.each([
    [false, 0, 'watching'],
    [false, 64, 'idle'],
    [true, 64, 'watching'],
    [true, 0, 'idle'],
  ])('notices the pointer at its snout (mirrored: %s, x: %s)', async (mirrored, clientX, state) => {
    const wrapper = mount(TurtleMascot, { props: { mirrored } });
    wrapper.element.getBoundingClientRect = () =>
      ({ left: 0, right: 64, top: 0, width: 64, height: 37 }) as DOMRect;

    window.dispatchEvent(new MouseEvent('pointermove', { clientX, clientY: 25 }));
    await vi.advanceTimersByTimeAsync(1100);

    expect(wrapper.attributes('data-state')).toBe(state);
    wrapper.unmount();
  });

  it('nods with its head alone', () => {
    const wrapper = mount(TurtleMascot, { props: { nod: 'beat' } });
    wrapper.vm.nodTo(0.456);

    expect(wrapper.get<SVGGElement>('.nod').element.style.getPropertyValue('--nod')).toBe('0.46');
    expect(wrapper.attributes('style')).toBeUndefined();
    wrapper.unmount();
  });
});
