import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { defineComponent, h, ref } from 'vue';

import FocusModeFrame from '../FocusModeFrame.vue';

/** A page around the frame: the shell's scroll area and a toggle that lives inside it. */
function mountFrame() {
  const active = ref(false);

  const Host = defineComponent({
    setup() {
      return () =>
        h('div', { 'data-slot': 'admin-scroll-area' }, [
          h(
            FocusModeFrame,
            {
              label: 'Grafikas',
              active: active.value,
              'onUpdate:active': (value: boolean) => {
                active.value = value;
              },
            },
            {
              default: ({ active: isActive, toggle }: { active: boolean; toggle: () => void }) =>
                h(
                  'button',
                  {
                    type: 'button',
                    'data-testid': 'toggle',
                    'aria-pressed': String(isActive),
                    onClick: toggle,
                  },
                  'toggle',
                ),
            },
          ),
        ]);
    },
  });

  const wrapper = mount(Host);

  return { wrapper, active };
}

describe('FocusModeFrame', () => {
  let wrapper: ReturnType<typeof mount> | undefined;

  afterEach(() => {
    wrapper?.unmount();
  });

  it('updates the active model when toggled', async () => {
    const mounted = mountFrame();
    wrapper = mounted.wrapper;

    const toggle = wrapper.get('[data-testid="toggle"]');
    await toggle.trigger('click');
    expect(mounted.active.value).toBe(true);
    expect(toggle.attributes('aria-pressed')).toBe('true');

    await toggle.trigger('click');
    expect(mounted.active.value).toBe(false);
  });
});
