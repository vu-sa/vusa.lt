import { expect, screen, userEvent, waitFor } from 'storybook/test';
import { h } from 'vue';

import preview from '#storybook/preview';
import ActionWindow from '@/Components/ActionWindow/ActionWindow.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import RelationshipLinkSheet from '@/Components/Relationships/RelationshipLinkSheet.vue';
import { Button } from '@/Components/ui/button';
import { createActionWindowProvider } from '@/Composables/useActionWindow';
import NotificationCard from '@/Features/Admin/Notifications/NotificationCard.vue';
import { actionWindowRoutes } from '@/mocks/adminToolFixtures';
import {
  handoffCase,
  pendingForCentral,
  relationshipSetUp,
  waitingNotification,
} from '@/mocks/agendaHandoffFixtures';
import { openHandoffThread } from '@/mocks/agendaHandoffStory';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame, openOverlay, OverlayTrigger } from '@/mocks/overlayStory';
import { processSteps } from '@/mocks/processStep';
import institutionPage from '@/Pages/Admin/People/ShowInstitution.stories';
import { InstitutionRelationKind } from '@/Types/enums';

import agendaItemPage from './ShowAgendaItem.stories';
import pendingPage from './ShowPendingAgendaItem.stories';

/**
 * One professor on the way from a faculty commission to the central one. Read the steps in order: each is the real
 * screen as the person named above it sees it. The data is made up, so the walkthrough of the same steps, not these
 * stories, proves that the server passes the item on.
 */
const meta = preview.meta({
  title: 'Admin/Processes/Agenda item handoff',
  globals: { surface: 'admin' },
  parameters: {
    layout: 'fullscreen',
    controls: { disable: true },
    docs: { story: { inline: false, height: '720px' } },
  },
  decorators: [
    processSteps('admin-processes-agenda-item-handoff', 'perduotas-klausimas', [
      {
        id: 'relationship-set-up',
        title: 'The relationship passes items on',
        who: 'Administrator',
      },
      {
        id: 'accepted-at-the-faculty',
        title: 'The faculty accepts the professor',
        who: 'Faculty representative',
      },
      {
        id: 'confirmed-at-the-faculty',
        title: 'Confirming passes the item on',
        who: 'Faculty representative',
      },
      { id: 'notification', title: 'A notice, without the name', who: 'Central representative' },
      { id: 'waiting', title: 'The item waits', who: 'Central representative' },
      {
        id: 'conversation',
        title: 'What was decided, and the conversation',
        who: 'Central representative',
      },
      {
        id: 'suggested-in-a-new-meeting',
        title: 'Suggested while recording the meeting',
        who: 'Central representative',
      },
      {
        id: 'linked-item',
        title: 'The new item knows the earlier one',
        who: 'Central representative',
      },
      { id: 'outcome-comes-back', title: 'The outcome comes back', who: 'Faculty representative' },
    ]),
  ],
});

export default meta;

type RecordPage = typeof agendaItemPage | typeof institutionPage | typeof pendingPage;
type RenderParameters = Parameters<NonNullable<RecordPage['input']['render']>>;

/** A record page as its own stories draw it, in one of their states. */
const recordPage = (page: RecordPage, state: string) => (_args: object, context: unknown) =>
  page.input.render!(
    { ...page.input.args, state } as RenderParameters[0],
    context as RenderParameters[1],
  );

export const RelationshipSetUp = meta.story({
  name: '1. Relationship set up',
  ...sheetForm(),
  render: () => () =>
    h(
      OverlayTrigger,
      { label: 'Redaguoti ryšį', class: 'p-4' },
      {
        default: ({ open, setOpen }: { open: boolean; setOpen: (value: boolean) => void }) =>
          h(RelationshipLinkSheet, {
            ...relationshipSetUp,
            subject: 'institution',
            kinds: [{ value: InstitutionRelationKind.Related, label: 'Susijusi' }],
            open,
            'onUpdate:open': setOpen,
          }),
      },
    ),
  play: openOverlay,
});

export const AcceptedAtTheFaculty = meta.story({
  name: '2. Accepted at the faculty',
  render: recordPage(agendaItemPage, 'ready_to_confirm'),
});

export const ConfirmedAtTheFaculty = meta.story({
  name: '3. Confirmed at the faculty',
  render: recordPage(agendaItemPage, 'passed_on'),
});

export const Notification = meta.story({
  name: '4. Notification',
  ...sheetForm(),
  render: () => () =>
    h(
      'div',
      { class: 'mx-auto max-w-2xl p-4' },
      h(
        CollectionRowList,
        { items: [waitingNotification], frame: 'panel' },
        {
          default: () => h(NotificationCard, { notification: waitingNotification }),
        },
      ),
    ),
});

export const Waiting = meta.story({
  name: '5. Waiting',
  render: recordPage(institutionPage, 'waiting'),
});

export const Conversation = meta.story({
  name: '6. Waiting item',
  render: recordPage(pendingPage, 'waiting'),
  play: openHandoffThread,
});

export const SuggestedInANewMeeting = meta.story({
  name: '7. Suggested in a new meeting',
  ...sheetForm({
    apiRoutes: {
      ...actionWindowRoutes,
      pendingAgendaItems: { data: pendingForCentral() },
      agendaTemplates: { data: [] },
    },
  }),
  render: () => ({
    components: { ActionWindow, Button },
    setup() {
      const actionWindow = createActionWindowProvider();
      const open = () => {
        actionWindow.open({ flow: 'meeting.create', institution: { ...handoffCase.central } });
        actionWindow.goTo('meeting.agenda');
      };

      return { open };
    },
    template:
      '<div class="p-4"><Button variant="outline" data-testid="overlay-trigger" @click="open">Fiksuoti posėdį</Button><ActionWindow /></div>',
  }),
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    await userEvent.click(await screen.findByTestId('meeting-agenda-pending'));
    await userEvent.click(
      await screen.findByRole('button', { name: new RegExp(handoffCase.data.full_name) }),
    );
    await waitFor(() => expect(screen.getByDisplayValue(handoffCase.data.full_name)).toBeVisible());
  },
});

export const LinkedItem = meta.story({
  name: '8. Linked item',
  render: recordPage(agendaItemPage, 'considered_before'),
});

export const OutcomeComesBack = meta.story({
  name: '9. Outcome comes back',
  render: recordPage(agendaItemPage, 'passed_on_decided'),
});
