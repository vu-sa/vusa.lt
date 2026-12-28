import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { TimePicker } from '@/Components/ui/time-picker';

const clearButton = 'button[aria-label="common.clear"]';

describe('TimePicker', () => {
  it('keeps the same input room whether or not a time is set, so the field never narrows', async () => {
    const wrapper = mount(TimePicker, { props: { clearable: true } });

    expect(wrapper.find('input').classes()).toContain('pr-9');
    expect(wrapper.find(clearButton).exists()).toBe(false);

    await wrapper.setProps({ modelValue: { hour: 14, minute: 30 } });

    expect(wrapper.find('input').classes()).toContain('pr-9');

    await wrapper.find(clearButton).trigger('click');
    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual([undefined]);
  });
});

describe('TimePicker typing', () => {
  const type = async (wrapper: ReturnType<typeof mount>, value: string) => {
    const input = wrapper.find('input');
    await input.setValue(value);
    return input.element as HTMLInputElement;
  };

  it('keeps only digits and one colon', async () => {
    const wrapper = mount(TimePicker);

    expect((await type(wrapper, '1a4:3b0:')).value).toBe('14:30');
  });

  it('accepts a typed time matching the configured interval', async () => {
    const wrapper = mount(TimePicker, { props: { minuteStep: 15 } });

    await wrapper.find('input').setValue('18:15');

    expect(wrapper.emitted('update:modelValue')).toEqual([[{ hour: 18, minute: 15 }]]);
  });

  it('saves a full time as soon as it is typed, off the minute step', async () => {
    const wrapper = mount(TimePicker, { props: { minuteStep: 5 } });

    await type(wrapper, '14:32');

    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual([{ hour: 14, minute: 32 }]);
  });

  it.each([
    ['9', '09:00', { hour: 9, minute: 0 }],
    ['14', '14:00', { hour: 14, minute: 0 }],
    ['930', '09:30', { hour: 9, minute: 30 }],
    ['1430', '14:30', { hour: 14, minute: 30 }],
    ['9:30', '09:30', { hour: 9, minute: 30 }],
  ])('completes %s to %s when leaving the field', async (typed, shown, time) => {
    const wrapper = mount(TimePicker);

    const input = await type(wrapper, typed);
    await wrapper.find('input').trigger('blur');

    expect(input.value).toBe(shown);
    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual([time]);
  });

  it.each(['25', '14:3', '1470'])(
    'puts back the saved time when %s is not a time',
    async (typed) => {
      const wrapper = mount(TimePicker, { props: { modelValue: { hour: 10, minute: 15 } } });

      const input = await type(wrapper, typed);
      await wrapper.find('input').trigger('blur');

      expect(input.value).toBe('10:15');
      expect(wrapper.emitted('update:modelValue')).toBeUndefined();
    },
  );

  it('clears a clearable time when the field is emptied, and restores a required one', async () => {
    const clearable = mount(TimePicker, {
      props: { modelValue: { hour: 10, minute: 15 }, clearable: true },
    });
    await type(clearable, '');
    await clearable.find('input').trigger('blur');
    expect(clearable.emitted('update:modelValue')?.at(-1)).toEqual([undefined]);

    const required = mount(TimePicker, { props: { modelValue: { hour: 10, minute: 15 } } });
    const input = await type(required, '');
    await required.find('input').trigger('blur');
    expect(input.value).toBe('10:15');
    expect(required.emitted('update:modelValue')).toBeUndefined();
  });
});

it('labels the input itself, so a form label and screen readers reach the field', () => {
  const wrapper = mount(TimePicker, { attrs: { id: 'start', 'aria-label': 'Pradžia' } });

  expect(wrapper.find('input').attributes()).toMatchObject({
    id: 'start',
    'aria-label': 'Pradžia',
  });
});

describe('TimePicker list', () => {
  const openList = async (props: InstanceType<typeof TimePicker>['$props']) => {
    const wrapper = mount(TimePicker, { props, attachTo: document.body });
    await wrapper.find('button[aria-label="common.choose_time"]').trigger('click');
    await flushPromises();
    const options = [...document.querySelectorAll<HTMLElement>('[role="option"]')];

    return { wrapper, options, times: options.map((option) => option.textContent?.trim()) };
  };

  // jsdom has no layout to scroll.
  beforeEach(() => {
    Element.prototype.scrollIntoView = vi.fn();
  });

  afterEach(() => {
    document.body.innerHTML = '';
  });

  it('offers the whole day by default', async () => {
    const { wrapper, times } = await openList({ minuteStep: 30 });

    expect(times[0]).toBe('00:00');
    expect(times.at(-1)).toBe('23:30');
    wrapper.unmount();
  });

  it('starts at the anchor, rounded down to the step, and runs the given hours forward', async () => {
    const { wrapper, times } = await openList({
      minuteStep: 15,
      suggestFrom: { hour: 14, minute: 10 },
      suggestionHours: 2,
    });

    expect(times[0]).toBe('14:00');
    expect(times.at(-1)).toBe('16:00');
    wrapper.unmount();
  });

  it('stops at the last allowed hour', async () => {
    const { wrapper, times } = await openList({
      minuteStep: 30,
      hourRange: [7, 22],
      suggestFrom: { hour: 20, minute: 0 },
    });

    expect(times.at(-1)).toBe('22:30');
    wrapper.unmount();
  });

  it('saves the picked time and closes', async () => {
    const { wrapper, options } = await openList({ minuteStep: 30 });

    options[3]!.click();
    await flushPromises();

    expect(wrapper.emitted('update:modelValue')).toEqual([[{ hour: 1, minute: 30 }]]);
    expect(document.querySelector('[role="option"]')).toBeNull();
    wrapper.unmount();
  });
});
