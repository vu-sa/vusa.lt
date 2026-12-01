import type { Meta } from '@storybook/vue3-vite';

import { isEditor, recordPageMeta, type RecordStory, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowProblem from './ShowProblem.vue';

const meta: Meta<RecordStoryArgs> = {
  ...recordPageMeta(ShowProblem, {
    states: { open: 'Open', in_progress: 'In progress', resolved: 'Resolved' },
    props: (args, title) => ({
      problem: {
        id: 'problem-1', title: { lt: title('Tvarkaraščiai paskelbiami per vėlai'), en: '' }, description: { lt: '<p>Studentai negali laiku pasirinkti dalykų.</p>', en: '' }, steps_taken: { lt: '', en: '' }, solution: { lt: '', en: '' },
        status: args.state, occurred_at: '2025-09-01', resolved_at: args.state === 'resolved' ? '2026-03-01' : null, categories: [{ id: 1, name: 'Procesai' }, { id: 2, name: 'Studijų kokybė' }],
        tenant: { id: 1, shortname: 'VU SA EVAF' }, responsible_user: null, created_by: { id: 'user-1', name: 'Ona Onaitė' }, institutions: [],
      },
      agendaItems: [], canUpdate: isEditor(args), canDelete: isEditor(args),
    }),
  }),
  title: 'Record pages/Problem',
};

export default meta;

/** The status is the control: an editor changes it right there. */
export const Open: RecordStory = { args: {} };

export const InProgress: RecordStory = { args: { state: 'in_progress' } };

export const Resolved: RecordStory = { args: { state: 'resolved' } };

export const Reader: RecordStory = { args: { access: 'reader' } };
