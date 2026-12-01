import type { Meta } from '@storybook/vue3-vite';

import { isEditor, recordPageMeta, type RecordStory, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';
import { AgendaItemType } from '@/Types/enums';

import ShowAgendaItem from './ShowAgendaItem.vue';

const vote = { id: 'vote-1', is_main: true, is_consensus: false, title: { lt: '', en: '' }, note: { lt: '', en: '' }, decision: 'positive', student_vote: 'positive', student_benefit: 'positive', order: 0 };

const meta: Meta<RecordStoryArgs> = {
  ...recordPageMeta(ShowAgendaItem, {
    states: { unset: 'No type', voting: 'Voting', private: 'Redacted' },
    props: (args, title) => {
      const voting = args.state === 'voting';
      const redacted = args.state === 'private';
      const meeting = { id: 'meeting-1', title: 'Posėdis', start_time: '2026-11-27T11:00:00Z', institutions: [{ id: 'institution-1', name: 'VU Senato Studijų komitetas' }] };

      return {
        agendaItem: {
          id: 'item-2', meeting_id: 'meeting-1', title: { lt: title('Dėl studijų programos pakeitimų'), en: '' }, order: 2, brought_by_students: voting, is_private: redacted,
          type: voting ? AgendaItemType.Voting : null,
          description: { lt: voting ? 'Svarstomi pasirenkamųjų dalykų pakeitimai nuo kitų mokslo metų.' : '', en: '' },
          student_position: { lt: voting ? 'Atstovai palaiko pakeitimus.' : '', en: '' },
          start_time: voting ? '13:30' : null, end_time: voting ? '14:00' : null, votes: voting ? [vote] : [], meeting,
        },
        siblingAgendaItems: [1, 2, 3].map(order => ({ id: `item-${order}`, title: `Klausimas ${order}`, order, brought_by_students: false, start_time: null, end_time: null, missing: null })),
        publicVisibility: voting ? { mode: 'public_page', url: 'https://www.vusa.lt' } : { mode: 'internal', url: null },
        abilities: { update: isEditor(args) && !redacted, delete: isEditor(args) && !redacted },
        problems: [], readOnly: !isEditor(args), isRedacted: redacted, meetingContext: meeting,
      };
    },
  }),
  title: 'Record pages/Agenda item',
};

export default meta;

export const WithoutType: RecordStory = { args: {} };

export const Voting: RecordStory = { args: { state: 'voting' } };

export const Redacted: RecordStory = { args: { state: 'private', access: 'reader' } };

export const LongTitle: RecordStory = { args: { longTitle: true } };
