import preview from '#storybook/preview';
import { isEditor, recordPageMeta, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';
import { AgendaItemType, MeetingKind, MeetingType } from '@/Types/enums';

import ShowMeeting from './ShowMeeting.vue';

const day = 24 * 60 * 60 * 1000;
const at = (offset: number) => new Date(Date.now() + offset * day).toISOString();

const item = (order: number, title: string, type: AgendaItemType | null) => ({
  id: `item-${order}`, order, title, type, is_private: false, brought_by_students: order === 2, start_time: null, end_time: null,
  votes: type === AgendaItemType.Voting ? [{ is_main: true, is_consensus: false, student_vote: 'positive', decision: 'positive', student_benefit: 'positive' }] : [],
  comments_count: order === 1 ? 2 : 0, has_notes: false, can: { update: true, delete: true },
});

const titles = ['Darbotvarkės tvirtinimas', 'Dėl studijų programos pakeitimų', 'Dėl stipendijų tvarkos', 'Kiti klausimai'];

const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowMeeting, {
    states: { incomplete: 'Incomplete', complete: 'Complete', no_agenda: 'No agenda', upcoming: 'Upcoming' },
    props: (args, title) => {
      const editor = isEditor(args);
      const incomplete = args.state === 'incomplete';
      const empty = args.state === 'no_agenda' || args.state === 'upcoming';

      return {
        meeting: {
          id: 'meeting-1', title: 'Posėdis', meeting_kind: null, inherited_meeting_kind: MeetingKind.Sitting, title_noun: 'posėdis',
          type: MeetingType.Remote, type_label: 'Nuotolinis posėdis', description: { lt: '', en: '' },
          start_time: at(args.state === 'upcoming' ? 7 : -4), end_time: null, created_at: at(-20), updated_at: at(-4),
          agenda_items: empty
            ? []
            : titles.map((name, index) => ({
                ...item(index + 1, name, incomplete ? null : index === 1 ? AgendaItemType.Voting : AgendaItemType.Informational),
                can: { update: editor, delete: editor },
              })),
          sharepointPath: '/Posedziai/1', sharepointFolderUrl: null, has_calendar_event: false, has_protocol: args.state === 'complete',
          institutions: [{ id: 'institution-1', name: title('VU Senato Studijų komitetas'), is_active: true, tenant_id: 1, tenant: { shortname: 'VU SA' } }],
        },
        representatives: ['Jonas Jonaitis', 'Ona Onaitė', 'Petras Petraitis'].map((name, index) => ({
          id: `user-${index}`, name, email: null, phone: null, facebook_url: null, pronouns: null, show_pronouns: false, profile_photo_path: null, profile_photo_focal_point: null,
        })),
        abilities: { update: editor, delete: editor, discard: false, createAgendaItems: editor, reorderAgendaItems: editor, attachInstitution: editor },
        completion: {
          status: empty ? 'no_items' : incomplete ? 'incomplete' : 'complete',
          missingActions: empty
            ? [{ type: 'agenda_missing' }]
            : incomplete
              ? titles.map((name, index) => ({ type: 'agenda_item_type_missing', agenda_item_id: `item-${index + 1}`, title: name, position: index + 1 }))
              : [],
        },
        publicVisibility: args.state === 'complete' ? { mode: 'public_page', url: 'https://www.vusa.lt' } : { mode: 'internal', url: null },
        recordNavigation: { position: 19, total: 24, previousHref: '/previous', nextHref: '/next', previousLabel: '10-28', nextLabel: '12-16' },
        files: [], tasks: [], documents: [], pendingDocuments: [], availableInstitutionsForAttach: [], incompleteTasksCount: 1, readOnly: !editor,
      };
    },
  }),
  title: 'Admin/Record pages/Meeting',
  tags: ['record-page', '!autodocs'],
});

export default meta;

export const Incomplete = meta.story();

export const Complete = meta.story({ args: { state: 'complete' } });

/** One brand button per job: the empty agenda offers its own in outline. */
export const NoAgenda = meta.story({ args: { state: 'no_agenda' } });

export const Upcoming = meta.story({ args: { state: 'upcoming' } });

export const Reader = meta.story({ args: { state: 'complete', access: 'reader' } });
