import preview from '#storybook/preview';

import DatedTimeline from './DatedTimeline.vue';

/**
 * What a record used to be and what it became, by day; the page fills each event.
 * For edits to the record's fields, use the change history instead.
 */
const meta = preview.meta({
  title: 'Admin UI/Record parts/Dated timeline',
  component: DatedTimeline as unknown as new () => {
    $props: {
      events: { kind: string; date: string; text: string }[];
      until?: (event: { kind: string }) => boolean;
    };
  },
  globals: { surface: 'admin' },
  args: {
    events: [
      {
        kind: 'took_over',
        date: '2024-11-05',
        text: 'Perėmė darbą iš Chemijos studijų programos komiteto',
      },
      { kind: 'rename', date: '2022-06-30', text: 'Vadinosi „Studijų komitetas“' },
    ],
    until: (event: { kind: string }) => event.kind === 'rename',
  },
  render: (args) => ({
    components: { DatedTimeline },
    setup: () => ({ args }),
    template:
      '<DatedTimeline v-slot="{ event }" v-bind="args"><p class="mt-0.5 text-sm">{{ event.text }}</p></DatedTimeline>',
  }),
});

export default meta;

export const Default = meta.story();
