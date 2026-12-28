import preview from '#storybook/preview';
import {
  isEditor,
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';

import ShowResponsibility from './ShowResponsibility.vue';

/**
 * Access managers open this admin record to review a responsibility and the people or duties that hold it.
 * Use the permission matrix to compare grants across responsibilities.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowResponsibility, {
    states: { purpose: 'With a purpose and gaps', plain: 'Plain' },
    props: (args, title) => {
      const purpose = args.state === 'purpose';

      return {
        responsibility: {
          id: 'role-1',
          name: 'coordinator',
          title: { lt: title('Koordinuoti studentų (-čių) atstovus (-es) padalinyje'), en: '' },
          description: { lt: 'Padeda atstovams ir prižiūri jų veiklą.', en: '' },
          display_title: title('Koordinuoti studentų (-čių) atstovus (-es) padalinyje'),
          purpose: purpose ? 'coordination' : null,
          purpose_label: purpose ? 'Atstovų koordinavimas' : null,
          purpose_drives: purpose ? 'Pagal ją randami atstovų koordinatoriai.' : null,
          purpose_scopes: [],
          is_super_admin: false,
          updated_at: null,
        },
        facts: {
          permissions: 24,
          duties: 18,
          direct: 6,
          via_types: 12,
          via_institutions: 0,
          users: 0,
          people: 21,
          gaps: purpose ? 3 : 0,
        },
        catalog: { areas: [], resources: [], retired: [] },
        grantedPermissions: [],
        legacyPermissions: [],
        attachableTypes: [],
        dutyTypeOptions: [],
        typeGrantBlockedBy: [],
        grants: { duties: [], dutyTypes: [], institutions: [], exemptions: [], users: [] },
        people: [],
        can: {
          update: isEditor(args),
          delete: isEditor(args),
          manageSettings: isEditor(args),
          removeUsers: false,
        },
      };
    },
  }),
  title: 'Admin/Access/Responsibility',
  component: ShowResponsibility,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

export const WithPurpose = meta.story();

export const Plain = meta.story({ args: { state: 'plain' } });

export const Reader = meta.story({ args: { access: 'reader' } });
