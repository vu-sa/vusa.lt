import type { Component } from 'vue';

import preview from '#storybook/preview';
import { categoryInstitutions, repInstitution, unitOffice } from '@/mocks/publicDirectoryFixtures';
import { publicStage } from '@/mocks/publicPageStory';

import NewInstitutionCard from './NewInstitutionCard.vue';
import StudentRepInstitutionCard from './StudentRepInstitutionCard.vue';

type State = 'standard' | 'withoutMedia';

const meta = preview.type<{ args: { state: State } }>().meta({
  title: 'Public/Contacts/Institution cards',
  component: NewInstitutionCard as Component,
  subcomponents: { StudentRepInstitutionCard },
  globals: { surface: 'public' },
  decorators: [publicStage()],
  parameters: { controls: { include: ['state'] }, docs: { story: { inline: false, height: '500px' } } },
  argTypes: { state: { control: 'inline-radio', options: ['standard', 'withoutMedia'] } },
  args: { state: 'standard' },
  render: args => ({
    components: { NewInstitutionCard, StudentRepInstitutionCard },
    setup: () => ({ args, unitOffice, unitWithoutMedia: categoryInstitutions[1], repInstitution }),
    template: `
      <div class="grid w-full max-w-4xl gap-5 sm:grid-cols-2">
        <NewInstitutionCard :institution="args.state === 'standard' ? unitOffice : unitWithoutMedia" />
        <StudentRepInstitutionCard :institution="repInstitution" />
      </div>
    `,
  }),
});

export default meta;

export const SideBySide = meta.story();
export const MissingMedia = meta.story({ args: { state: 'withoutMedia' } });
