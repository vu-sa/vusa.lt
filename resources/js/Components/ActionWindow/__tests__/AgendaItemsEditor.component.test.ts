import { mount } from '@vue/test-utils';
import { describe, it, expect } from 'vite-plus/test';
import { defineComponent, h, ref } from 'vue';

import AgendaItemsEditor from '@/Components/ActionWindow/AgendaItemsEditor.vue';

/**
 * The window's own agenda editor, deliberately much smaller than the meeting page's:
 * a question is a line of text, and the list has to behave like one on a phone.
 */
const mountEditor = (initial: string[] = [''], initialPrivate: boolean[] = []) => {
  const items = ref(initial);
  const privateFlags = ref(initialPrivate);

  const wrapper = mount(
    defineComponent({
      setup: () => () =>
        h(AgendaItemsEditor, {
          modelValue: items.value,
          'onUpdate:modelValue': (value: string[]) => {
            items.value = value;
          },
          privateFlags: privateFlags.value,
          'onUpdate:privateFlags': (value: boolean[]) => {
            privateFlags.value = value;
          },
        }),
    }),
  );

  return { wrapper, items, privateFlags };
};

const inputs = (wrapper: ReturnType<typeof mount>) => wrapper.findAll('input');

describe('AgendaItemsEditor.vue', () => {
  it('starts with a single empty line', () => {
    const { wrapper } = mountEditor();

    expect(inputs(wrapper)).toHaveLength(1);
    expect(wrapper.find('[role="switch"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('meetings.privacy.creation_hint');
  });

  it('renders one input per existing question, numbered', () => {
    const { wrapper } = mountEditor(['Pirmas', 'Antras']);

    expect(inputs(wrapper)).toHaveLength(2);
    expect(wrapper.text()).toContain('1.');
    expect(wrapper.text()).toContain('2.');
  });

  it('typing updates the bound list', async () => {
    const { wrapper, items } = mountEditor();
    await inputs(wrapper)[0]!.setValue('Biudžetas');

    expect(items.value).toEqual(['Biudžetas']);
  });

  it('Enter opens the next line rather than submitting', async () => {
    const { wrapper, items } = mountEditor(['Pirmas']);
    await inputs(wrapper)[0]!.trigger('keydown.enter');

    expect(items.value).toEqual(['Pirmas', '']);
  });

  it('the add button appends a line and never submits an enclosing form', async () => {
    const { wrapper, items } = mountEditor(['Pirmas']);
    const buttons = wrapper.findAll('button');
    for (const button of buttons) {
      expect(button.attributes('type')).toBe('button');
    }
    await buttons.at(-1)!.trigger('click');

    expect(items.value).toEqual(['Pirmas', '']);
  });

  it('toggles per-row privacy with aria-pressed and keeps flags aligned on add and remove', async () => {
    const { wrapper, items, privateFlags } = mountEditor(['Pirmas', 'Antras']);
    const locks = () => wrapper.findAll('[data-action="toggle-private"]');

    expect(locks()).toHaveLength(2);
    expect(locks()[0]!.attributes('aria-pressed')).toBe('false');

    await locks()[1]!.trigger('click');
    expect(privateFlags.value).toEqual([false, true]);
    expect(locks()[1]!.attributes('aria-pressed')).toBe('true');

    await inputs(wrapper)[0]!.trigger('keydown.enter');
    expect(items.value).toEqual(['Pirmas', '', 'Antras']);
    expect(privateFlags.value).toEqual([false, false, true]);

    await wrapper.findAll('[data-action="remove-agenda-item"]')[0]!.trigger('click');
    expect(items.value).toEqual(['', 'Antras']);
    expect(privateFlags.value).toEqual([false, true]);
  });

  it('removing a line drops it', async () => {
    const { wrapper, items } = mountEditor(['Pirmas', 'Antras']);
    // Each row's own remove button, not the trailing "add another".
    await wrapper.findAll('[data-action="remove-agenda-item"]')[0]!.trigger('click');

    expect(items.value).toEqual(['Antras']);
  });

  it('never leaves the list empty, so there is always somewhere to type', async () => {
    const { wrapper, items } = mountEditor(['Vienintelis']);
    await wrapper.findAll('[data-action="remove-agenda-item"]')[0]!.trigger('click');

    expect(items.value).toEqual(['']);
  });

  it('backspace on an empty line removes it, the way list editors behave', async () => {
    const { wrapper, items } = mountEditor(['Pirmas', '']);
    await inputs(wrapper)[1]!.trigger('keydown.backspace');

    expect(items.value).toEqual(['Pirmas']);
  });

  it('backspace on the last remaining line leaves it alone', async () => {
    const { wrapper, items } = mountEditor(['']);
    await inputs(wrapper)[0]!.trigger('keydown.backspace');

    expect(items.value).toEqual(['']);
  });
});
