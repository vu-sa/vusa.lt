import type { Meta } from '@storybook/vue3-vite';

import { isEditor, recordPageMeta, type RecordStory, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowResponsibility from './ShowResponsibility.vue';

const meta: Meta<RecordStoryArgs> = {
  ...recordPageMeta(ShowResponsibility, {
    states: { purpose: 'With a purpose and gaps', plain: 'Plain' },
    props: (args, title) => {
      const purpose = args.state === 'purpose';

      return {
        responsibility: {
          id: 'role-1', name: 'coordinator', title: { lt: title('Studentų atstovų koordinatorius'), en: '' }, description: { lt: 'Padeda atstovams ir prižiūri jų veiklą.', en: '' }, display_title: title('Studentų atstovų koordinatorius'),
          purpose: purpose ? 'coordination' : null, purpose_label: purpose ? 'Atstovų koordinavimas' : null, purpose_drives: purpose ? 'Pagal ją randami atstovų koordinatoriai.' : null, purpose_scopes: [], is_super_admin: false, updated_at: null,
        },
        facts: { permissions: 24, duties: 18, direct: 6, via_types: 12, via_institutions: 0, users: 0, people: 21, gaps: purpose ? 3 : 0 },
        catalog: { areas: [], resources: [], retired: [] }, grantedPermissions: [], legacyPermissions: [], attachableTypes: [], dutyTypeOptions: [], typeGrantBlockedBy: [],
        grants: { duties: [], dutyTypes: [], institutions: [], users: [] }, people: [],
        can: { update: isEditor(args), delete: isEditor(args), manageSettings: isEditor(args), removeUsers: false },
      };
    },
  }),
  title: 'Record pages/Responsibility',
};

export default meta;

export const WithPurpose: RecordStory = { args: {} };

export const Plain: RecordStory = { args: { state: 'plain' } };

export const Reader: RecordStory = { args: { access: 'reader' } };
