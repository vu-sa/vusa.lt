import { CalendarDate } from '@internationalized/date';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { DatePicker, DateRangePicker, DateTimePicker } from '@/Components/ui/date-picker';
import { TimePicker } from '@/Components/ui/time-picker';

import FormFieldWrapper from './FormFieldWrapper.vue';

/** One picker per kind of date: a day, a moment, a period or a time. Type the value, or pick it from the icon. */
const meta = preview.meta({
  title: 'Admin/Forms/Building blocks/Date and time',
  component: DateTimePicker,
  globals: { surface: 'admin' },
});

export default meta;

const components = { DatePicker, DateRangePicker, DateTimePicker, FormFieldWrapper, TimePicker };

export const Pickers = meta.story({
  render: () => ({
    components,
    setup: () => ({
      day: ref(new Date('2026-09-14T09:00:00Z')),
      moment: ref(new Date('2026-09-14T07:30:00Z')),
      period: ref({ start: new CalendarDate(2026, 9, 14), end: new CalendarDate(2026, 9, 20) }),
      time: ref({ hour: 10, minute: 30 }),
    }),
    template: `
      <div class="grid max-w-3xl gap-6 p-6 sm:grid-cols-2">
        <FormFieldWrapper id="story-day" label="Diena"><DatePicker id="story-day" v-model="day" clearable /></FormFieldWrapper>
        <FormFieldWrapper id="story-moment" label="Diena ir laikas"><DateTimePicker id="story-moment" v-model="moment" clearable /></FormFieldWrapper>
        <FormFieldWrapper id="story-period" label="Laikotarpis"><DateRangePicker id="story-period" v-model="period" /></FormFieldWrapper>
        <FormFieldWrapper id="story-time" label="Laikas"><TimePicker id="story-time" v-model="time" clearable /></FormFieldWrapper>
      </div>
    `,
  }),
});

export const Empty = meta.story({
  render: () => ({
    components,
    template: `
      <div class="grid max-w-3xl gap-6 p-6 sm:grid-cols-2">
        <FormFieldWrapper id="empty-day" label="Diena"><DatePicker id="empty-day" /></FormFieldWrapper>
        <FormFieldWrapper id="empty-moment" label="Diena ir laikas"><DateTimePicker id="empty-moment" /></FormFieldWrapper>
        <FormFieldWrapper id="empty-period" label="Laikotarpis"><DateRangePicker id="empty-period" /></FormFieldWrapper>
        <FormFieldWrapper id="empty-time" label="Laikas"><TimePicker id="empty-time" /></FormFieldWrapper>
      </div>
    `,
  }),
});

/** Disabled, invalid, and the two smaller sizes for dense rows. */
export const States = meta.story({
  render: () => ({
    components,
    setup: () => ({ day: new Date('2026-09-14T09:00:00Z'), time: { hour: 10, minute: 30 } }),
    template: `
      <div class="grid max-w-3xl gap-6 p-6 sm:grid-cols-2">
        <DatePicker aria-label="Išjungta diena" :model-value="day" disabled />
        <TimePicker aria-label="Išjungtas laikas" :model-value="time" disabled />
        <DatePicker aria-label="Klaidinga diena" :model-value="day" aria-invalid="true" />
        <DateTimePicker aria-label="Klaidingas laikas" :model-value="day" aria-invalid="true" />
        <DatePicker aria-label="Maža diena" :model-value="day" size="sm" clearable />
        <TimePicker aria-label="Mažas laikas" :model-value="time" size="sm" clearable />
        <DatePicker aria-label="Mažiausia diena" :model-value="day" size="xs" clearable />
        <TimePicker aria-label="Mažiausias laikas" :model-value="time" size="xs" clearable />
      </div>
    `,
  }),
});
