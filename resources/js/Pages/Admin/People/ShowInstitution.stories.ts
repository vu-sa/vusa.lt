import preview from '#storybook/preview';
import { isEditor, recordPageMeta, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';
import { InstitutionActivityStatus, InstitutionScope } from '@/Types/enums';

import ShowInstitution from './ShowInstitution.vue';

const people = ['Jonas Jonaitis', 'Ona Onaitė', 'Petras Petraitis'].map((name, index) => ({ id: `user-${index}`, name, email: null, profile_photo_path: null, profile_photo_focal_point: null }));

const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowInstitution, {
    states: { healthy: 'Active', overdue: 'Overdue', inactive: 'Inactive' },
    props: (args, title) => {
      const editor = isEditor(args);

      return {
        institution: {
          id: 'institution-1', name: title('VU FsF Taryba'), is_active: args.state !== 'inactive', description: null, types: [{ id: 1, title: 'Taryba' }], managers: [people[0]], secretaries: [],
          sharepointPath: '/Institucijos/1', sharepointFolderUrl: null, has_files: false, has_public_meetings: true, governance_scope: InstitutionScope.University,
          duties_count: 4, meetings_count: 51, problems_count: 0, related_institutions_count: 0, tenant: { id: 1, shortname: 'VU SA FsF' },
        },
        overview: {
          activity_status: {
            status: args.state === 'overdue' ? InstitutionActivityStatus.Overdue : InstitutionActivityStatus.Healthy, requires_action: args.state === 'overdue', priority: 0, periodicity_days: 30,
            effective_days_since_activity: 20, progress_percentage: null, last_activity_type: null, last_activity_at: null, last_meeting_at: '2026-11-11T13:00:00Z', next_meeting_at: null,
            active_check_in_until: null, last_completed_check_in_at: null,
          },
          current_users: people, recentMeetings: [], meetings_count: 51, meetings_hidden: false,
        },
        can: { update: editor, delete: editor, recordMeeting: editor, reportActivity: editor, askAboutActivity: editor, createProblem: editor, manageLinks: editor },
        canViewActivityRequests: false, incompleteTasksCount: 5, relationKinds: [], duties: [], overviewDuties: [], knowledgePages: [], tasks: [], problems: [], files: [],
        relatedInstitutions: [], institutionLinks: [], management: null, readOnly: !editor, subscription: null,
      };
    },
  }),
  title: 'Admin/Record pages/Institution',
  tags: ['record-page', '!autodocs'],
});

export default meta;

export const Active = meta.story();

export const Overdue = meta.story({ args: { state: 'overdue' } });

export const Inactive = meta.story({ args: { state: 'inactive' } });

export const Reader = meta.story({ args: { access: 'reader' } });
