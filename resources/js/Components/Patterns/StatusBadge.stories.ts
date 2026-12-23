import { computed } from 'vue';

import preview from '#storybook/preview';
import {
  contentStatuses,
  reservationResourceStatuses,
  studentBenefitStatuses,
  supportRequestStatuses,
  taskStatuses,
  voteStatuses,
  type StatusPresentation,
} from '@/Constants/statusIcons';

import StatusBadge from './StatusBadge.vue';

const sampleStatuses: Record<string, StatusPresentation> = {
  'task:pending': Object.values(taskStatuses)[0]!,
  'task:completed': Object.values(taskStatuses)[1]!,
  'reservation:lent': Object.values(reservationResourceStatuses)[0]!,
  'content:published': Object.values(contentStatuses)[0]!,
  'vote:positive': Object.values(voteStatuses)[0]!,
  'support:open': Object.values(supportRequestStatuses)[0]!,
};

interface StatusBadgeArgs {
  sample: string;
  voice?: 'brand' | 'sentence';
}

/**
 * Semantic status badge paired with status icon maps in `Constants/statusIcons.ts`.
 * Sentence case by default; content publishing and operating statuses auto-uppercase.
 */
const meta = preview.type<{ args: StatusBadgeArgs }>().meta({
  title: 'Admin/Patterns/StatusBadge',
  component: StatusBadge,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
  argTypes: {
    sample: { control: 'select', options: Object.keys(sampleStatuses), description: 'Status preset from Constants/statusIcons.ts' },
    voice: { control: 'inline-radio', options: [undefined, 'sentence', 'brand'] },
  },
  args: {
    status: Object.values(taskStatuses)[0]!,
    sample: 'task:pending',
    voice: undefined,
  },
});

export default meta;

export const Default = meta.story({
  parameters: { controls: { include: ['sample', 'voice'] } },
  render: args => ({
    components: { StatusBadge },
    setup() {
      const status = computed(() => sampleStatuses[args.sample] ?? Object.values(taskStatuses)[0]!);

      return { args, status };
    },
    template: '<div class="bg-background p-6"><StatusBadge :status="status" :voice="args.voice" /></div>',
  }),
});

export const AllStatusFamilies = meta.story({
  render: () => ({
    components: { StatusBadge },
    setup() {
      const groups = [
        ['Rezervacijos', reservationResourceStatuses],
        ['Balsai', voteStatuses],
        ['Nauda studentams', studentBenefitStatuses],
        ['Užduotys', taskStatuses],
        ['Turinys', contentStatuses],
        ['Pagalba', supportRequestStatuses],
      ];

      return { groups };
    },
    template: `
      <div class="flex flex-col gap-6 bg-background p-6 text-foreground">
        <section v-for="([title, statuses]) in groups" :key="title" class="flex flex-col gap-2">
          <h2 class="text-xs font-medium uppercase tracking-wide text-muted-foreground">{{ title }}</h2>
          <div class="flex flex-wrap gap-2">
            <StatusBadge v-for="(status, key) in statuses" :key="key" :status="status" />
          </div>
        </section>
      </div>
    `,
  }),
});
