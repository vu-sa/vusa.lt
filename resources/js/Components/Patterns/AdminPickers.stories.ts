import { ref } from 'vue';

import preview from '#storybook/preview';
import { DatePicker, DateTimePicker } from '@/Components/ui/date-picker';
import { TimePicker } from '@/Components/ui/time-picker';

interface PickerStoryArgs {
  clearable: boolean;
  minuteStep: number;
  disabled: boolean;
}

/** Date, time, and combined date-time controls used across Mano VU SA forms. */
const meta = preview.type<{ args: PickerStoryArgs }>().meta({
  title: 'Admin/Patterns/Admin Pickers',
  component: DatePicker,
  subcomponents: { DateTimePicker, TimePicker },
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' }, controls: { include: ['clearable', 'minuteStep', 'disabled'] } },
  argTypes: {
    clearable: { control: 'boolean' },
    minuteStep: { control: 'inline-radio', options: [5, 10, 15, 30] },
    disabled: { control: 'boolean' },
  },
  args: {
    clearable: true,
    minuteStep: 15,
    disabled: false,
  },
});

export default meta;

export const Controls = meta.story({
  render: args => ({
    components: { DatePicker, DateTimePicker, TimePicker },
    setup() {
      const date = ref(new Date(Date.UTC(2026, 8, 19, 12)));
      const dateTime = ref(new Date(2026, 8, 19, 18, 0));
      const time = ref({ hour: 18, minute: 0 });

      return { args, date, dateTime, time };
    },
    template: `
      <div class="grid max-w-xl gap-4 bg-background p-6 text-foreground">
        <DatePicker v-model="date" :clearable="args.clearable" :disabled="args.disabled" />
        <TimePicker v-model="time" :clearable="args.clearable" :minute-step="args.minuteStep" :disabled="args.disabled" />
        <DateTimePicker v-model="dateTime" :minute-step="args.minuteStep" :disabled="args.disabled" />
      </div>
    `,
  }),
});
