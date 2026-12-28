import preview from '#storybook/preview';
import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import { Button } from '@/Components/ui/button';
import { meetingCompletionStatuses } from '@/Constants/statusIcons';

import PreviewChipList from './PreviewChipList.vue';
import PreviewFact from './PreviewFact.vue';
import PreviewFacts from './PreviewFacts.vue';
import PreviewLink from './PreviewLink.vue';
import PreviewPane from './PreviewPane.vue';
import PreviewSection from './PreviewSection.vue';
import StatusBadge from './StatusBadge.vue';

const institutions = Array.from({ length: 9 }, (_, i) => ({
  id: i,
  name: `Fakulteto taryba ${i + 1}`,
  href: '#',
  meta: 'MIF',
}));
const agenda = [
  'Dėl studijų programų atnaujinimo',
  'Dėl stipendijų fondo paskirstymo',
  'Kiti klausimai',
];

/** Split-view record preview pane used beside collections, on the glass its frame there brings. */
const meta = preview.type<{ args: { loading: boolean } }>().meta({
  title: 'Admin UI/Overlays/Preview',
  component: PreviewPane,
  subcomponents: { PreviewFacts, PreviewFact, PreviewSection, PreviewChipList, PreviewLink },
  globals: { surface: 'admin' },
  argTypes: { loading: { control: 'boolean' } },
  args: {
    eyebrow: 'Posėdis',
    entityType: 'meeting',
    title: 'Senato posėdis',
    href: '#',
    subtitle: 'VU Senatas',
    loading: false,
  },
  render: ({ loading, ...pane }) => ({
    components: {
      Button,
      PreviewChipList,
      PreviewFact,
      PreviewFacts,
      PreviewLink,
      PreviewPane,
      PreviewSection,
      StatusBadge,
    },
    setup() {
      const status = Object.values(meetingCompletionStatuses)[0];

      return { agenda, institutions, loading, pane, status };
    },
    template: `
      <div class="p-6"><div class="max-w-xl u-panel text-foreground">
        <PreviewPane v-bind="pane">
          <template #badges><StatusBadge :status /></template>
          <template #actions>
            <Button as-child variant="outline" size="sm">
              <PreviewLink action :href="pane.href">Atidaryti</PreviewLink>
            </Button>
            <Button variant="outline" size="sm">Redaguoti</Button>
          </template>
          <PreviewFacts>
            <PreviewFact label="Data" value="2026-10-25 14:00" tabular />
            <PreviewFact label="Punktai" :value="agenda.length" tabular />
            <PreviewFact label="Padalinys" />
          </PreviewFacts>
          <PreviewSection title="Susijusios institucijos" :count="institutions.length">
            <PreviewChipList :items="institutions" :max="6" more-href="#" />
          </PreviewSection>
          <PreviewSection title="Darbotvarkė" :loading>
            <ol class="divide-y divide-border">
              <li v-for="(item, index) in agenda" :key="item" class="flex items-start gap-3 py-2 text-sm first:pt-0 last:pb-0">
                <span class="mt-0.5 text-xs tabular-nums text-muted-foreground">{{ index + 1 }}</span>{{ item }}
              </li>
            </ol>
          </PreviewSection>
          <PreviewSection title="Atstovai" empty empty-message="Atstovų nėra" />
        </PreviewPane>
      </div></div>
    `,
  }),
});

export default meta;

export const Record = meta.story();

/** The agenda is fetched after the pane opens. */
export const Loading = meta.story({ args: { loading: true } });

/** People place their avatar directly beside their name instead of after the actions. */
export const MediaBefore = meta.story({
  args: {
    eyebrow: 'Narys',
    entityType: 'user',
    title: 'Ieva Petrauskaitė',
    subtitle: 'ieva@vusa.lt',
    mediaPosition: 'before',
  },
  render: ({ loading: _loading, ...pane }) => ({
    components: { Button, PreviewFact, PreviewFacts, PreviewLink, PreviewPane, UserAvatar },
    setup: () => ({
      pane,
      person: { id: 'u1', name: 'Ieva Petrauskaitė', profile_photo_path: null },
    }),
    template: `
      <div class="p-6"><div class="max-w-xl u-panel text-foreground">
        <PreviewPane v-bind="pane">
          <template #media><UserAvatar :user="person" :size="56" /></template>
          <template #actions>
            <Button as-child variant="outline" size="sm">
              <PreviewLink action :href="pane.href">Atidaryti</PreviewLink>
            </Button>
          </template>
          <PreviewFacts>
            <PreviewFact label="El. paštas" value="ieva@vusa.lt" />
            <PreviewFact label="Padalinys" value="VU SA MIF" />
          </PreviewFacts>
        </PreviewPane>
      </div></div>
    `,
  }),
});
