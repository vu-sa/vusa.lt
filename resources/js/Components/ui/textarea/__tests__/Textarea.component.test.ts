import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import { Textarea } from '..';

describe('Textarea', () => {
  it('passes its attributes and class to the text area, not to the frame', () => {
    const wrapper = mount(Textarea, {
      attrs: { id: 'note', maxlength: 10 },
      props: { modelValue: 'Tekstas', class: 'min-h-48' },
    });
    const field = wrapper.get('textarea');

    expect(field.attributes()).toMatchObject({ id: 'note', maxlength: '10' });
    expect(field.classes()).toContain('min-h-48');
    expect(wrapper.attributes('id')).toBeUndefined();
  });

  it('is dragged taller by its bottom strip', async () => {
    const wrapper = mount(Textarea);
    const strip = wrapper.get('[data-slot="field-resize"]').element as HTMLElement;
    strip.setPointerCapture = vi.fn();
    strip.dispatchEvent(new MouseEvent('pointerdown', { clientY: 100, bubbles: true }));
    strip.dispatchEvent(new MouseEvent('pointermove', { clientY: 400, bubbles: true }));
    await nextTick();

    expect(wrapper.get('textarea').attributes('style')).toContain('height: 300px');
  });

  it.each([{ props: { resizable: false } }, { attrs: { disabled: true } }])(
    'has no strip when it cannot be resized',
    (options) => {
      expect(mount(Textarea, options).find('[data-slot="field-resize"]').exists()).toBe(false);
    },
  );
});
