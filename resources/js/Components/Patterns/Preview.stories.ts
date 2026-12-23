import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { meetingCompletionStatuses } from '@/Constants/statusIcons';

import PreviewChipList from './PreviewChipList.vue';
import PreviewFact from './PreviewFact.vue';
import PreviewFacts from './PreviewFacts.vue';
import PreviewPane from './PreviewPane.vue';
import PreviewSection from './PreviewSection.vue';
import StatusBadge from './StatusBadge.vue';

const institutions = Array.from({ length: 9 }, (_, i) => ({ id: i, name: `Fakulteto taryba ${i + 1}`, href: '#', meta: 'MIF' }));

/** Split-view record preview pane used beside collections. */
const meta = preview.meta({
  title: 'Admin/Patterns/Preview',
  component: PreviewPane,
  subcomponents: { PreviewFacts, PreviewFact, PreviewSection, PreviewChipList },
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
  args: {
    eyebrow: 'Posėdis',
    entityType: 'meeting',
    title: 'Senato posėdis',
    href: '#',
    subtitle: 'VU Senatas',
  },
});

export default meta;

export const Record = meta.story({
  render: args => ({
    components: { Button, PreviewChipList, PreviewFact, PreviewFacts, PreviewPane, PreviewSection, StatusBadge },
    setup() {
      const status = Object.values(meetingCompletionStatuses)[0];

      return { args, institutions, status };
    },
    template: `
      <div class="max-w-xl border border-border bg-background text-foreground">
        <PreviewPane v-bind="args">
          <template #badges><StatusBadge :status /></template>
          <template #actions>
            <Button variant="brand" size="sm">Atidaryti</Button>
            <Button variant="outline" size="sm">Redaguoti</Button>
          </template>
          <PreviewFacts>
            <PreviewFact label="Data" value="2026-10-25 14:00" tabular />
            <PreviewFact label="Punktai" :value="0" tone="attention" />
            <PreviewFact label="Padalinys" />
          </PreviewFacts>
          <PreviewSection title="Susijusios institucijos" :count="institutions.length">
            <PreviewChipList :items="institutions" :max="6" more-href="#" />
          </PreviewSection>
          <PreviewSection title="Darbotvarkė" loading />
          <PreviewSection title="Atstovai" empty empty-message="Atstovų nėra" />
        </PreviewPane>
      </div>
    `,
  }),
});
