import { Briefcase } from '@lucide/vue';

import preview from '#storybook/preview';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { OverviewSection } from '@/Components/Patterns';
import { withPageProps } from '@/mocks/withPageProps';

import MyDutyTermRow from './MyDutyTermRow.vue';
import type { MyDutyTerm } from './MyDutyTermRow.vue';

const sampleTerm: MyDutyTerm = {
  id: 'term-1',
  dutyName: 'Studentų atstovas',
  useOriginalDutyName: false,
  dutyHref: '/mano/duties/1',
  institutionName: 'VU MIF taryba',
  institutionIsActive: true,
  institutionHref: '/mano/institutions/1',
  tenant: 'VU SA MIF',
  representsTenant: null,
  startDate: '2025-09-01',
  endDate: null,
  isExOfficio: false,
  roles: [
    {
      title: 'Studentų atstovas',
      description: 'Atstovauja studentams institucijos posėdžiuose, fiksuoja darbotvarkės klausimus ir informuoja padalinį apie priimtus sprendimus.',
    },
    {
      title: 'Institucijos sekretorius',
      description: null,
    },
  ],
};

/**
 * Collapsible duty term row used on the "Mano atsakomybės ir pareigybės" page inside an attached
 * `CollectionRowList`.
 */
const meta = preview.meta({
  title: 'Admin/Features/MyDutyTermRow',
  component: MyDutyTermRow,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
  decorators: [
    withPageProps({
      app: { locale: 'lt', env: 'local', path: 'mano/profile/roles', url: 'https://www.vusa.test' },
      auth: {
        user: {
          id: 'u1',
          name: 'Ona Onaitė',
          pronouns: { lt: 'ji/jos', en: 'she/her' },
        },
        can: { index: {}, create: {}, forceDelete: {} },
      },
    }),
  ],
  args: {
    term: sampleTerm,
    defaultOpen: true,
  },
  render: args => ({
    components: { CollectionRowList, MyDutyTermRow, OverviewSection },
    setup: () => ({ args, Briefcase }),
    template: `
      <div class="mx-auto max-w-4xl p-6">
        <OverviewSection variant="home" :icon="Briefcase" title="Dabartinės pareigybės" :count="1">
          <CollectionRowList :items="[args.term]" frame="attached" :item-key="item => item.id" :row-hover="() => false">
            <template #default="{ item }">
              <MyDutyTermRow :term="item" :default-open="args.defaultOpen" />
            </template>
          </CollectionRowList>
        </OverviewSection>
      </div>
    `,
  }),
});

export default meta;

export const Open = meta.story({
  args: {
    defaultOpen: true,
  },
});

export const Closed = meta.story({
  args: {
    defaultOpen: false,
  },
});

export const WithoutResponsibilities = meta.story({
  args: {
    term: {
      ...sampleTerm,
      id: 'term-empty',
      dutyName: 'Narys',
      roles: [],
    },
    defaultOpen: true,
  },
});

export const ExOfficioAndInactive = meta.story({
  args: {
    term: {
      ...sampleTerm,
      id: 'term-ex-officio',
      institutionName: 'VU Senato studijų komitetas',
      institutionIsActive: false,
      institutionHref: null,
      dutyHref: null,
      representsTenant: 'VU SA ChGF',
      isExOfficio: true,
      endDate: '2026-06-30',
    },
    defaultOpen: false,
  },
});
