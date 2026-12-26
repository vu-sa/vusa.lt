import preview from '#storybook/preview';
import { isEditor, recordPageMeta, type RecordPageStoryMeta, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowType from './ShowType.vue';

/**
 * Staff open this admin record to review an institution or duty type, its linked records and its relationships.
 * Use the type form to change its own details.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowType, {
    states: { institutionType: 'Institution type', dutyType: 'Duty type' },
    props: (args, title) => ({
      typeKind: args.state,
      contentType: { id: 1, title: { lt: title('Taryba'), en: '' }, description: { lt: '', en: '' }, slug: 'taryba', parent_id: null },
      attachedModels: args.state === 'dutyType'
        ? [{ id: 'duty-1', name: 'Studentų atstovas' }]
        : [{ id: 'institution-1', name: 'VU Senatas' }],
      modelOptions: [],
      responsibilityGrants: [],
      responsibleDuties: [],
      typeLinks: [],
      relationKinds: [],
      typeOptions: [],
      can: { update: isEditor(args), delete: isEditor(args), manageLinks: isEditor(args), manageAssignments: false, manageResponsibilities: false },
    }),
  }),
  title: 'Admin/Types and categories/Type',
  component: ShowType,
  tags: ['record-page', '!autodocs'],
} as RecordPageStoryMeta);

export default meta;

export const InstitutionType = meta.story();

export const DutyType = meta.story({ args: { state: 'dutyType' } });

export const Reader = meta.story({ args: { access: 'reader' } });
