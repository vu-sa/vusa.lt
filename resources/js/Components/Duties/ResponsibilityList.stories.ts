import preview from '#storybook/preview';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';

import ResponsibilityList from './ResponsibilityList.vue';

/**
 * The responsibilities of one duty or duty type, wherever they are listed. Put it in a panel; the
 * people who hold one responsibility are a `CollectionRowList` instead.
 */
const meta = preview.meta({
  title: 'Admin/Access/Responsibility list',
  component: ResponsibilityList,
  globals: { surface: 'admin' },
  args: {
    items: [
      {
        id: '1',
        title: 'Atstovauti studentams savo darinyje',
        description:
          'Fiksuoja posėdžius ir darbotvarkės klausimus, informuoja padalinį apie priimtus sprendimus.',
      },
      { id: '2', title: 'Atnaujinti ir tvarkyti problemų sąrašą', description: null },
    ],
  },
  render: (args) => ({
    components: { ResponsibilityList },
    setup: () => ({ args, PANEL_CLASS }),
    template: `<div class="mx-auto max-w-4xl p-6"><div :class="[PANEL_CLASS, 'p-4']">
      <ResponsibilityList v-bind="args" />
    </div></div>`,
  }),
});

export default meta;

export const Default = meta.story();

export const WithMetaAndActions = meta.story({
  args: {
    items: [
      {
        id: '1',
        title: 'Atstovauti studentams savo darinyje',
        description: 'Fiksuoja posėdžius ir darbotvarkės klausimus.',
        href: '/mano/responsibilities/1',
      },
      {
        id: '2',
        title: 'Atnaujinti ir tvarkyti problemų sąrašą',
        description: 'Kelia, redaguoja ir trina padalinio problemas.',
        href: '/mano/responsibilities/2',
        muted: true,
      },
    ],
  },
  render: (args) => ({
    components: { Badge, Button, ResponsibilityList },
    setup: () => ({ args, PANEL_CLASS }),
    template: `<div class="mx-auto max-w-4xl p-6"><div :class="[PANEL_CLASS, 'p-4']">
      <ResponsibilityList v-bind="args">
        <template #meta="{ item }"><Badge v-if="item.muted" variant="outline">Netaikoma</Badge>Per tipą „Koordinatoriai“</template>
        <template #actions="{ item }"><Button variant="ghost" size="sm" voice="sentence" class="shrink-0">{{ item.muted ? 'Taikyti vėl' : 'Netaikyti' }}</Button></template>
      </ResponsibilityList>
    </div></div>`,
  }),
});
