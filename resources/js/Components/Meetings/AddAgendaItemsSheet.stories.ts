import preview from '#storybook/preview';
import { pendingForCentral } from '@/mocks/agendaHandoffFixtures';
import { publicTemplate, staffEvaluationTemplate } from '@/mocks/agendaTemplates';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import AddAgendaItemsSheet from './AddAgendaItemsSheet.vue';

/** Adds items one by one, from pasted text, or from an earlier meeting. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(AddAgendaItemsSheet, 'Pridėti klausimų'),
  title: 'Admin/Meetings/Add agenda items',
  component: AddAgendaItemsSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    meetingId: 'meeting-1',
    recentAgendas: [
      {
        id: 'meeting-0',
        start_time: '2026-09-15T15:00:00Z',
        institution_name: 'MIF taryba',
        agenda_items: [
          { title: 'Dėl darbotvarkės tvirtinimo', is_private: false },
          { title: 'Dėl studijų programų vertinimo', is_private: true },
          { title: 'Kiti klausimai', is_private: false },
        ],
      },
    ],
  },
});

export default meta;

export const OneByOne = meta.story();

export const WithTemplates = meta.story({
  args: { agendaTemplateSchemas: [staffEvaluationTemplate, publicTemplate] },
});

/** Another body passed items on: a tap turns one into a filled row. */
export const WithWaitingItems = meta.story({ args: { pending: pendingForCentral() } });

export const Paste = meta.story({ args: { initialMode: 'paste' } });

export const PasteWithTemplates = meta.story({
  args: { initialMode: 'paste', agendaTemplateSchemas: [staffEvaluationTemplate, publicTemplate] },
});

export const FromPreviousMeeting = meta.story({ args: { initialMode: 'previous' } });
