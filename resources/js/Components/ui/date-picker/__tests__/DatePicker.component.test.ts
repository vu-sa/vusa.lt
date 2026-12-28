import { CalendarDate, CalendarDateTime } from '@internationalized/date';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { computed, nextTick } from 'vue';

import { useCoarsePointer } from '@/Composables/useCoarsePointer';

import DatePicker from '../DatePicker.vue';
import DateRangePicker from '../DateRangePicker.vue';
import DateTimePicker from '../DateTimePicker.vue';

vi.mock('@/Composables/useCoarsePointer', () => ({
  useCoarsePointer: vi.fn(() => computed(() => false)),
}));

afterEach(() => vi.mocked(useCoarsePointer).mockReturnValue(computed(() => false)));

describe('admin date and time pickers', () => {
  it('keeps partial keyboard input visible until a valid date commits', async () => {
    const wrapper = mount(DatePicker, {
      props: {
        modelValue: '2026-09-19',
        'onUpdate:modelValue': (value) => {
          void wrapper.setProps({ modelValue: value });
        },
      },
    });
    const input = wrapper.find('input');

    for (const value of [
      '2026-09-1',
      '2026-09-',
      '',
      '2',
      '20',
      '202',
      '2026',
      '2026-',
      '2026-1',
      '2026-10',
      '2026-10-',
      '2026-10-2',
    ]) {
      await input.setValue(value);

      expect(input.element.value).toBe(value);
      expect(wrapper.emitted('update:modelValue')).toBeUndefined();
      expect(wrapper.emitted('change')).toBeUndefined();
    }

    await input.setValue('2026-10-20');
    await input.trigger('blur');

    expect(input.element.value).toBe('2026-10-20');
    expect(wrapper.emitted('update:modelValue')).toEqual([[new Date('2026-10-20T12:00:00Z')]]);
    expect(wrapper.emitted('change')).toEqual([[new Date('2026-10-20T12:00:00Z')]]);
  });

  it('opens from a click into the text and keeps the caret there', async () => {
    const wrapper = mount(DatePicker, {
      props: { modelValue: '2026-09-19' },
      attachTo: document.body,
    });
    const input = wrapper.find('input');
    input.element.focus();

    await input.trigger('click');
    await flushPromises();

    expect(document.querySelector('[data-slot="popover-content"]')).not.toBeNull();
    expect(document.activeElement).toBe(input.element);

    await input.setValue('2026-10-20');
    await input.trigger('keydown', { key: 'Enter' });
    await flushPromises();

    expect(wrapper.emitted('update:modelValue')).toEqual([[new Date('2026-10-20T12:00:00Z')]]);
    expect(document.querySelector('[data-slot="popover-content"]')).toBeNull();
    wrapper.unmount();
  });

  it.each(['2026-09-1', '2026-02-30', '2026-09-20extra'])(
    'reverts invalid text %s on blur without clearing the model',
    async (value) => {
      const wrapper = mount(DatePicker, { props: { modelValue: '2026-09-19' } });
      const input = wrapper.find('input');

      await input.setValue(value);
      expect(input.element.value).toBe(value);
      await input.trigger('blur');

      expect(input.element.value).toBe('2026-09-19');
      expect(wrapper.emitted('update:modelValue')).toBeUndefined();
      expect(wrapper.emitted('blur')).toHaveLength(1);
    },
  );

  it('commits an intentionally emptied text input on blur', async () => {
    const wrapper = mount(DatePicker, { props: { modelValue: '2026-09-19', clearable: true } });
    const input = wrapper.find('input');

    await input.setValue('');
    expect(wrapper.emitted('update:modelValue')).toBeUndefined();
    await input.trigger('blur');

    expect(wrapper.emitted('update:modelValue')).toEqual([[undefined]]);
    expect(wrapper.emitted('change')).toEqual([[undefined]]);
  });

  it('clears immediately with the clear button', async () => {
    const wrapper = mount(DatePicker, { props: { modelValue: '2026-09-19', clearable: true } });

    await wrapper.find('button[aria-label="common.clear"]').trigger('click');

    expect(wrapper.find('input').element.value).toBe('');
    expect(wrapper.emitted('update:modelValue')).toEqual([[undefined]]);
  });

  it('updates a draft when the parent replaces the date', async () => {
    const wrapper = mount(DatePicker, { props: { modelValue: '2026-09-19' } });

    await wrapper.find('input').setValue('2026-09-');
    await wrapper.setProps({ modelValue: '2025-07-01' });

    expect(wrapper.find('input').element.value).toBe('2025-07-01');
  });

  it('preserves immediate date and clear events for the native input', async () => {
    vi.mocked(useCoarsePointer).mockReturnValue(computed(() => true));
    const wrapper = mount(DatePicker);
    const input = wrapper.find('input[type="date"]');

    await input.setValue('2026-09-19');
    await wrapper.setProps({ modelValue: '2026-09-19' });
    await input.setValue('');

    const events = [[new Date('2026-09-19T12:00:00Z')], [undefined]];
    expect(wrapper.emitted('update:modelValue')).toEqual(events);
    expect(wrapper.emitted('change')).toEqual(events);
  });

  it('preserves the native range picker dates and time components', async () => {
    vi.mocked(useCoarsePointer).mockReturnValue(computed(() => true));
    const wrapper = mount(DateRangePicker, {
      props: {
        modelValue: {
          start: new CalendarDateTime(2026, 9, 19, 9, 30),
          end: new CalendarDateTime(2026, 9, 20, 18),
        },
      },
    });
    const inputs = wrapper.findAll('input[type="date"]');

    await inputs[0].setValue('2026-09-18');

    const events = [
      [
        {
          start: new CalendarDateTime(2026, 9, 18, 9, 30),
          end: new CalendarDateTime(2026, 9, 20, 18),
        },
      ],
    ];
    expect(wrapper.emitted('update:modelValue')).toEqual(events);
    expect(wrapper.emitted('change')).toEqual(events);

    await inputs[1].setValue('');

    expect(wrapper.emitted('update:modelValue')).toEqual(events);
  });

  it('emits a noon-UTC Date for a typed ISO date', async () => {
    const wrapper = mount(DatePicker);

    await wrapper.find('input').setValue('2026-09-19');

    const date = wrapper.emitted('update:modelValue')?.[0]?.[0] as Date;
    expect(date.toISOString()).toBe('2026-09-19T12:00:00.000Z');
  });

  it.each([new Date(Number.NaN), 'invalid'])(
    'treats an invalid model value (%s) as empty',
    (modelValue) => {
      const wrapper = mount(DateTimePicker, { props: { modelValue } });

      expect(wrapper.findAll('input').map((input) => input.element.value)).toEqual(['']);
      expect(wrapper.emitted('update:modelValue')).toBeUndefined();
      wrapper.unmount();
    },
  );
});

it('puts form validation attributes on the date input', () => {
  const wrapper = mount(DatePicker, {
    attrs: { required: true, 'aria-invalid': true, 'aria-describedby': 'date-error' },
  });

  expect(wrapper.find('input').attributes()).toMatchObject({
    required: '',
    'aria-invalid': 'true',
    'aria-describedby': 'date-error',
  });
  expect(wrapper.attributes('aria-describedby')).toBeUndefined();
});

describe('DateTimePicker typing', () => {
  const mountMoment = (props: InstanceType<typeof DateTimePicker>['$props'] = {}) => {
    const wrapper = mount(DateTimePicker, {
      props: {
        modelValue: new Date('2026-09-14T07:30:00Z'),
        timeZone: 'Europe/Vilnius',
        ...props,
        'onUpdate:modelValue': (value: Date | null) => {
          void wrapper.setProps({ modelValue: value });
        },
      },
    });
    const input = wrapper.find('input');
    const type = async (value: string) => {
      await input.setValue(value);
      await input.trigger('blur');
      await nextTick();
    };
    const saved = () =>
      (wrapper.emitted('update:modelValue') ?? []).map(
        ([value]) => (value as Date | null)?.toISOString() ?? null,
      );

    return { input, type, saved };
  };

  it('shows and saves the wall clock of its own time zone', async () => {
    const { input, type, saved } = mountMoment();
    expect(input.element.value).toBe('2026-09-14 10:30');

    await type('2026-12-01 09:15');

    expect(saved()).toEqual(['2026-12-01T07:15:00.000Z']);
  });

  it('keeps the time when only a date is typed, and starts at noon when there is none', async () => {
    const existing = mountMoment();
    await existing.type('2026-09-15');
    expect(existing.saved()).toEqual(['2026-09-15T07:30:00.000Z']);

    const empty = mountMoment({ modelValue: null });
    await empty.type('2026-09-15');
    expect(empty.input.element.value).toBe('2026-09-15 12:00');
  });

  it.each(['2026-02-31 10:00', '2026-09-14 25:00', 'rytoj', '2026-09-01 10:00', ''])(
    'puts back the saved moment for "%s"',
    async (typed) => {
      const { input, type, saved } = mountMoment({ minDate: new CalendarDate(2026, 9, 10) });

      await type(typed);

      expect(saved()).toEqual([]);
      expect(input.element.value).toBe('2026-09-14 10:30');
    },
  );

  it('empties a clearable moment', async () => {
    const { type, saved } = mountMoment({ clearable: true });

    await type('');

    expect(saved()).toEqual([null]);
  });
});

describe('picking', () => {
  afterEach(() => {
    document.body.innerHTML = '';
  });

  it('closes the calendar once a day is picked', async () => {
    const wrapper = mount(DatePicker, {
      props: { modelValue: '2026-09-14' },
      attachTo: document.body,
    });

    await wrapper.find('button[aria-label="common.choose_date"]').trigger('click');
    await flushPromises();
    document.querySelector<HTMLElement>('[data-value="2026-09-17"]')!.click();
    await flushPromises();

    expect((wrapper.emitted('update:modelValue')!.at(-1)![0] as Date).toISOString()).toBe(
      '2026-09-17T12:00:00.000Z',
    );
    expect(document.querySelector('[data-value="2026-09-17"]')).toBeNull();
    wrapper.unmount();
  });

  it('puts the range label target on the field itself', () => {
    const wrapper = mount(DateRangePicker, {
      props: {
        id: 'period',
        modelValue: { start: new CalendarDate(2026, 9, 14), end: new CalendarDate(2026, 9, 20) },
      },
    });

    expect(wrapper.find('button#period').text()).toBe('2026-09-14 – 2026-09-20');
  });
});
