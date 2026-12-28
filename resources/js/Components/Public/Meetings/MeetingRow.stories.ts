import preview from '#storybook/preview';
import { HairlineList } from '@/Components/Public/Base';

import MeetingRow from './MeetingRow.vue';

/** One meeting in the meetings directory (with the body's name) and on the body's own page (without it). */
const meta = preview.meta({
  title: 'Public/Meetings/Meeting row',
  component: MeetingRow,
  globals: { surface: 'public' },
  args: {
    href: '#',
    date: '2025-11-12T14:00:00+02:00',
    title: 'MIF taryba',
    questions: 5,
    agreed: 1,
    decided: 2,
  },
  render: (args) => ({
    components: { HairlineList, MeetingRow },
    setup: () => ({ args }),
    template:
      '<HairlineList as="ul" class="w-full max-w-3xl"><MeetingRow v-bind="args" /></HairlineList>',
  }),
});

export default meta;

export const Playground = meta.story();

/** Every sentence a row can end with, and rows with nothing to say. */
export const Outcomes = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { HairlineList, MeetingRow },
    template: `
      <HairlineList as="ul" class="w-full max-w-3xl">
        <MeetingRow href="#" date="2025-11-12T14:00:00+02:00" :questions="5" :agreed="1" :decided="2" />
        <MeetingRow href="#" date="2025-10-08T14:00:00+03:00" :questions="3" :agreed="3" :decided="3" />
        <MeetingRow href="#" date="2025-09-17T14:00:00+03:00" :questions="1" :agreed="0" :decided="1" />
        <MeetingRow href="#" date="2025-06-04T00:00:00+03:00" date-only note="Sprendimas el. paštu" :questions="1" />
        <MeetingRow href="#" date="2025-05-14T14:00:00+03:00" />
      </HairlineList>
    `,
  }),
});
