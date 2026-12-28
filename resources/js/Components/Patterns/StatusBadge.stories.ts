import { computed } from 'vue';

import preview from '#storybook/preview';
import * as statusIcons from '@/Constants/statusIcons';
import type { StatusPresentation } from '@/Constants/statusIcons';
import { SupportRequestStatus, VoteValue } from '@/Types/enums';

import StatusBadge from './StatusBadge.vue';

const {
  contentStatuses,
  reservationResourceStatuses,
  supportRequestStatuses,
  taskStatuses,
  voteStatuses,
} = statusIcons;

/** Every registry, so a new family shows here without being listed. */
const FAMILIES: Record<string, Record<string, StatusPresentation>> = {
  ...Object.fromEntries(
    Object.entries(statusIcons).filter(
      ([, value]) =>
        typeof value === 'object' &&
        Object.values(value).every((entry) => typeof entry === 'object' && 'icon' in entry),
    ),
  ),
  single: Object.fromEntries(
    Object.entries(statusIcons).filter(([, value]) => typeof value === 'object' && 'icon' in value),
  ),
} as Record<string, Record<string, StatusPresentation>>;

const sampleStatuses: Record<string, StatusPresentation> = {
  'task:pending': taskStatuses.open,
  'task:completed': taskStatuses.completed,
  'reservation:lent': reservationResourceStatuses.lent,
  'content:published': contentStatuses.published,
  'vote:positive': voteStatuses[VoteValue.Positive],
  'support:new': supportRequestStatuses[SupportRequestStatus.New],
};

interface StatusBadgeArgs {
  sample: string;
  voice?: 'brand' | 'sentence';
}

/**
 * Use this badge to show a record or task's status with its shared label, colour and icon.
 * Use EntityTypeMark to identify the kind of record.
 */
const meta = preview.type<{ args: StatusBadgeArgs }>().meta({
  title: 'Admin UI/Actions and status/Status badge',
  component: StatusBadge,
  globals: { surface: 'admin' },
  argTypes: {
    sample: {
      control: 'select',
      options: Object.keys(sampleStatuses),
      description: 'Status preset from Constants/statusIcons.ts',
    },
    voice: { control: 'inline-radio', options: [undefined, 'sentence', 'brand'] },
  },
  args: {
    status: taskStatuses.open,
    sample: 'task:pending',
    voice: undefined,
  },
});

export default meta;

export const Default = meta.story({
  parameters: { controls: { include: ['sample', 'voice'] } },
  render: (args) => ({
    components: { StatusBadge },
    setup() {
      const status = computed(() => sampleStatuses[args.sample] ?? taskStatuses.open);

      return { args, status };
    },
    template:
      '<div class="bg-background p-6"><StatusBadge :status="status" :voice="args.voice" /></div>',
  }),
});

export const AllStatusFamilies = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { StatusBadge },
    setup() {
      const groups = Object.entries(FAMILIES);

      return { groups };
    },
    template: `
      <div class="flex flex-col gap-6 bg-background p-6 text-foreground">
        <section v-for="[title, statuses] in groups" :key="title" class="flex flex-col gap-2">
          <h2 class="text-xs text-muted-foreground">{{ title }}</h2>
          <div class="flex flex-wrap gap-2">
            <StatusBadge v-for="(status, key) in statuses" :key="key" :status="status" />
          </div>
        </section>
      </div>
    `,
  }),
});
