import preview from '#storybook/preview';
import { dayAt } from '@/Pages/Admin/recordPageFixtures';
import { isEditor, recordPageMeta, type RecordPageStoryMeta, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowDuty from './ShowDuty.vue';

const holder = {
  id: 'user-1',
  name: 'Ona Onaitė',
  email: 'ona@vusa.lt',
  phone: null,
  pronouns: null,
  show_pronouns: false,
  profile_photo_path: null,
  pivot: { id: 'term-1', duty_id: 'duty-1', dutiable_id: 'user-1', dutiable_type: 'user', start_date: dayAt(-90), end_date: null, via_dutiable_id: null, tenant_id: null, tenant: null, study_programs: [], study_degrees: [] },
};

/**
 * Staff open this admin record to see who holds a duty, review past terms and manage assignments where permitted.
 * Use the institution record to see all of its duties together.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowDuty, {
    states: { vacant: 'Vacant', occupied: 'Occupied', inactive: 'Inactive' },
    props: (args, title) => ({
      duty: {
        id: 'duty-1',
        name: title('Komunikacijos koordinatorius'),
        email: 'komunikacija@vusa.lt',
        places_to_occupy: 2,
        description: '<p>Rūpinasi padalinio komunikacija.</p>',
        institution_id: 'institution-1',
        order: 0,
        contacts_grouping: 'none',
        is_active: args.state !== 'inactive',
        former_names: [],
        sharepointPath: null,
        sharepointFolderUrl: null,
        institution: { id: 'institution-1', name: 'VU SA Matematikos ir informatikos fakultete', is_active: true, tenant: { id: 3, shortname: 'VU SA MIF' } },
        users: args.state === 'vacant' ? [] : [holder],
        types: [{ id: 1, title: 'Koordinatoriai' }],
      },
      can: { update: isEditor(args), managePeople: isEditor(args), assignQuota: false, reviewExOfficio: false },
      otherDuties: [],
      studyPrograms: [],
      quotaTenants: [],
      lineage: { events: [], predecessorTerms: [], suggestedLinkDate: '2026-12-01' },
      responsibilities: { items: [] },
      files: [],
    }),
  }),
  title: 'Admin/People/Duty',
  component: ShowDuty,
  tags: ['record-page', '!autodocs'],
} as RecordPageStoryMeta);

export default meta;

export const Vacant = meta.story();

export const Occupied = meta.story({ args: { state: 'occupied' } });

export const Inactive = meta.story({ tags: ['variant'], args: { state: 'inactive' } });

export const Reader = meta.story({ args: { access: 'reader' } });
