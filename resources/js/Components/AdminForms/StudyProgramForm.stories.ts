import preview from '#storybook/preview';
import { tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import StudyProgramForm from './StudyProgramForm.vue';

/** Study programme and the committees that look after it. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Studies/Study programme form',
  component: StudyProgramForm,
  globals: { surface: 'admin' },
  args: {
    studyProgram: {
      id: 'program-1',
      name: text('Informatika', 'Informatics'),
      degree: 'BA',
      tenant_id: 3,
      languages: ['lt', 'en'],
      state_code: '6121BX001',
      ...timestamps,
    } as never,
    tenants: tenants as never,
    committees: [{ id: 'inst-3', name: 'Informatikos SPK' }],
    committeeTypeIds: [3],
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    studyProgram: {
      name: text(),
      degree: 'BA',
      tenant_id: null,
      languages: null,
      state_code: null,
    } as never,
    committees: [],
    rememberKey: 'CreateStudyProgram',
    enableDelete: false,
  },
});

export const Edit = meta.story();

export const InUse = meta.story({ args: { inUse: true } });

export const NoCommittees = meta.story({ args: { committees: [] } });

/** One programme can belong to several committees. */
export const SeveralCommittees = meta.story({
  args: {
    committees: [
      { id: 'inst-3', name: 'Informatikos SPK' },
      { id: 'inst-4', name: 'Programų sistemų SPK' },
    ],
  },
});
