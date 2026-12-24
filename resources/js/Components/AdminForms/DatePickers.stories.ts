import { ref } from 'vue';

import preview from '#storybook/preview';
import { DatePicker, DateRangePicker, DateTimePicker } from '@/Components/ui/date-picker';
import { TimePicker } from '@/Components/ui/time-picker';

import FormFieldWrapper from './FormFieldWrapper.vue';

/** One picker per kind of date: a day, a moment, a period or a time. Weeks start on Monday, in the interface language. */
const meta = preview.meta({
  title: 'Admin/Forms/Building blocks/Date and time',
  component: DateTimePicker,
  globals: { surface: 'admin' },
});

export default meta;

export const Pickers = meta.story({
  render: () => ({
    components: { DatePicker, DateRangePicker, DateTimePicker, FormFieldWrapper, TimePicker },
    setup: () => ({
      day: ref(new Date('2026-09-14T09:00:00Z')),
      moment: ref(new Date('2026-09-14T07:30:00Z')),
      period: ref(undefined),
      time: ref({ hour: 10, minute: 30 }),
    }),
    template: `
      <div class="grid max-w-3xl gap-6 p-6 sm:grid-cols-2">
        <FormFieldWrapper id="story-day" label="Diena"><DatePicker id="story-day" v-model="day" /></FormFieldWrapper>
        <FormFieldWrapper id="story-moment" label="Diena ir laikas"><DateTimePicker id="story-moment" v-model="moment" variant="popover" /></FormFieldWrapper>
        <FormFieldWrapper id="story-period" label="Laikotarpis"><DateRangePicker id="story-period" v-model="period" /></FormFieldWrapper>
        <FormFieldWrapper id="story-time" label="Laikas"><TimePicker id="story-time" v-model="time" /></FormFieldWrapper>
      </div>
    `,
  }),
});
