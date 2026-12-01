import type { Meta } from '@storybook/vue3-vite';

import { isEditor, recordPageMeta, type RecordStory, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowType from './ShowType.vue';

const meta: Meta<RecordStoryArgs> = {
  ...recordPageMeta(ShowType, {
    states: { institutionType: 'Institution type', dutyType: 'Duty type' },
    props: (args, title) => ({
      typeKind: args.state,
      contentType: { id: 1, title: { lt: title('Taryba'), en: '' }, description: { lt: '', en: '' }, slug: 'taryba', parent_id: null },
      attachedModels: [{ id: 'institution-1', name: 'VU Senatas' }], modelOptions: [], responsibilityGrants: [], responsibleDuties: [], typeLinks: [], relationKinds: [], typeOptions: [],
      can: { update: isEditor(args), delete: isEditor(args), manageLinks: isEditor(args), manageAssignments: false, manageResponsibilities: false },
    }),
  }),
  title: 'Record pages/Type',
};

export default meta;

export const InstitutionType: RecordStory = { args: {} };

export const DutyType: RecordStory = { args: { state: 'dutyType' } };

export const Reader: RecordStory = { args: { access: 'reader' } };
