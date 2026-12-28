import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  categoryInstitutions,
  repInstitution,
  repInstitutionVariants,
  unitOffice,
} from '@/mocks/publicDirectoryFixtures';
import { publicStage } from '@/mocks/publicPageStory';

import NewInstitutionCard from './NewInstitutionCard.vue';
import StudentRepInstitutionCard from './StudentRepInstitutionCard.vue';

type State = 'standard' | 'withoutMedia';

/**
 * Use the full card for public directories that show an institution's photo, description and contact links.
 * Use the compact representative institution card for directories that group many representative bodies together.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  title: 'Public/Contacts/Institution cards',
  component: NewInstitutionCard as Component,
  subcomponents: { StudentRepInstitutionCard },
  globals: { surface: 'public' },
  decorators: [publicStage()],
  parameters: {
    controls: { include: ['state'] },
    docs: { story: { inline: false, height: '500px' } },
  },
  argTypes: { state: { control: 'inline-radio', options: ['standard', 'withoutMedia'] } },
  args: { state: 'standard' },
  render: (args) => ({
    components: { NewInstitutionCard, StudentRepInstitutionCard },
    setup: () => ({ args, unitOffice, unitWithoutMedia: categoryInstitutions[1], repInstitution }),
    template: `
      <div class="grid w-full max-w-4xl gap-5 sm:grid-cols-2">
        <NewInstitutionCard :institution="args.state === 'standard' ? unitOffice : unitWithoutMedia" />
        <StudentRepInstitutionCard :institution="repInstitution" scope="vu" />
      </div>
    `,
  }),
});

export default meta;

export const SideBySide = meta.story();
export const MissingMedia = meta.story({ args: { state: 'withoutMedia' } });

/** The representative card in every shape it takes, and a mixed row as search results show it. */
export const ManyBodies = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { NewInstitutionCard, StudentRepInstitutionCard },
    setup: () => ({
      bodies: repInstitutionVariants,
      units: [
        unitOffice,
        categoryInstitutions[1],
        {
          ...unitOffice,
          id: 'logo',
          name: 'VU SA Filosofijos fakultete',
          image_url: null,
          image_media: null,
          logo_url: '/images/placeholders/foto2.jpg',
        },
      ],
    }),
    template: `
      <div class="grid w-full max-w-6xl items-start gap-4 md:grid-cols-2 lg:grid-cols-3">
        <StudentRepInstitutionCard v-for="body in bodies" :key="body.id" :institution="body" :scope="body.governance_scope" />
        <NewInstitutionCard v-for="unit in units" :key="unit.id" :institution="unit" />
        <StudentRepInstitutionCard :institution="{ ...bodies[0], name: 'VU SA Parlamentas' }" scope="vusa" />
      </div>
    `,
  }),
});
