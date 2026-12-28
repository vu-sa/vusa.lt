import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import FocalPointPicker from '../FocalPointPicker.vue';

describe('FocalPointPicker', () => {
  it('moves the point with the arrow keys and stops at the edge', async () => {
    const wrapper = mount(FocalPointPicker, {
      props: { imageUrl: '/photo.jpg', modelValue: '50% 1%' },
    });
    const image = wrapper.get('[role="slider"]');

    await image.trigger('keydown', { key: 'ArrowRight' });
    await image.trigger('keydown', { key: 'ArrowUp', shiftKey: true });
    await image.trigger('keydown', { key: 'Tab' });

    expect(wrapper.emitted('update:modelValue')).toEqual([['52% 1%'], ['50% 0%']]);
  });

  it('follows the pointer only while it is pressed', () => {
    const wrapper = mount(FocalPointPicker, { props: { imageUrl: '/photo.jpg' } });
    const image = wrapper.get('[role="slider"]');
    image.element.getBoundingClientRect = () =>
      ({ left: 0, top: 0, width: 200, height: 100 }) as DOMRect;

    image.element.setPointerCapture = vi.fn();
    // jsdom has no PointerEvent coordinates.
    const point = (type: string, clientX = 0, clientY = 0) =>
      image.element.dispatchEvent(new MouseEvent(type, { clientX, clientY }));

    point('pointermove', 10, 10);
    point('pointerdown', 100, 20);
    point('pointermove', 150, 50);
    point('pointerup');
    point('pointermove', 10, 10);

    expect(wrapper.emitted('update:modelValue')).toEqual([['50% 20%'], ['75% 50%']]);
  });
});
