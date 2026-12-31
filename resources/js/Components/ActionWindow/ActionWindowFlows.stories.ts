import { expect, screen, userEvent, waitFor } from 'storybook/test';
import { onUnmounted } from 'vue';
import { toast } from 'vue-sonner';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { Toaster } from '@/Components/ui/sonner';
import { createActionWindowProvider, type OpenOptions } from '@/Composables/useActionWindow';
import { everyWorkspace } from '@/mocks/adminPageStory';
import { actionWindowRoutes } from '@/mocks/adminToolFixtures';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame, openOverlay } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import ActionWindow from './ActionWindow.vue';

interface Args {
  flow: NonNullable<OpenOptions['flow']>;
  knownInstitution: boolean;
}

/** The real flows with answered requests: choose a flow, open it and click through. */
const meta = preview.type<{ args: Args }>().meta({
  ...sheetForm({
    apiRoutes: actionWindowRoutes,
    pageProps: { adminNavigation: { workspaces: everyWorkspace } },
  }),
  title: 'Admin UI/Action window/Flows',
  component: ActionWindow,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' }, docs: { story: { inline: false, height: '640px' } } },
  argTypes: {
    flow: {
      control: 'select',
      options: [
        'meeting.create',
        'check-in',
        'meeting.complete',
        'institution.report',
        'activity.request',
      ],
    },
    knownInstitution: {
      control: 'boolean',
      description:
        'Opened from an institution: skips the first step of a meeting, a check-in or a report',
    },
  },
  args: { flow: 'meeting.create', knownInstitution: false },
  render: (args) => ({
    components: { ActionWindow, Button },
    setup() {
      const actionWindow = createActionWindowProvider();
      const open = () =>
        actionWindow.open({
          flow: args.flow,
          institution: args.knownInstitution ? { id: 'inst-1', name: 'MIF taryba' } : null,
        });

      return { open };
    },
    template: `
      <Button variant="outline" data-testid="overlay-trigger" @click="open">Atidaryti</Button>
      <ActionWindow />`,
  }),
});

export default meta;

/** Screens load on demand, and the first one can take over a second in CI. */
const choose = async (name: RegExp) =>
  userEvent.click(await screen.findByRole('button', { name }, { timeout: 5000 }));

/** Walks every step up to the review. */
export const NewMeeting = meta.story({
  parameters: { controls: { disable: true } },
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    await choose(/MIF taryba/);
    await screen.findByText('Kaip vyks posėdis?');
    await choose(/Gyvas/);
    await choose(/Vakar/);
    await choose(/18:00/);
    await choose(/Praleisti/);
    await waitFor(() =>
      expect(screen.getByRole('button', { name: 'Fiksuoti posėdį' })).toBeEnabled(),
    );
  },
});

/** The first conference near a new cadence offers to begin it; the switch starts on. */
export const ConferenceBeginsCadence = meta.story({
  parameters: {
    controls: { disable: true },
    apiRoutes: {
      meetingCadenceSuggestion: {
        data: { suggested_cadence: { id: 'cadence-27', label: '2027–2028' } },
      },
    },
  },
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    await choose(/MIF taryba/);
    await screen.findByText('Kaip vyks posėdis?');
    await choose(/Gyvas/);
    await choose(/Vakar/);
    await choose(/18:00/);
    await choose(/Praleisti/);
    const toggle = await screen.findByRole('switch', { name: /2027–2028/ });
    await expect(toggle).toBeChecked();
    await userEvent.click(toggle);
    await expect(toggle).not.toBeChecked();
  },
});

/** Picking another day opens the calendar inside the same step, which splits its segment. */
export const OtherDay = meta.story({
  parameters: { controls: { disable: true } },
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    await choose(/MIF taryba/);
    await screen.findByText('Kaip vyks posėdis?');
    await choose(/Gyvas/);
    await choose(/kitą datą/);
    await waitFor(() =>
      expect(
        document.querySelectorAll(
          '[data-slot="action-window-progress"] > span:nth-child(3) > span',
        ),
      ).toHaveLength(2),
    );
  },
});

/** A lasting toast stays visible alongside the open action window. */
export const WithLastingToast = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { ActionWindow, Button, Toaster },
    setup() {
      const actionWindow = createActionWindowProvider();
      onUnmounted(() => toast.dismiss());

      const open = () => {
        toast.info('Darbotvarkė atnaujinta', { duration: Infinity });
        actionWindow.open({ flow: 'meeting.create' });
      };

      return { open };
    },
    template: `
      <Button variant="outline" data-testid="overlay-trigger" @click="open">Atidaryti</Button>
      <ActionWindow />
      <Toaster rich-colors close-button />`,
  }),
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    const message = await screen.findByText('Darbotvarkė atnaujinta');
    await waitFor(() => expect(message).toBeVisible());
    await expect(await screen.findByRole('button', { name: /MIF taryba/ })).toBeVisible();
  },
});

export const WithLastingToastPhone = WithLastingToast.extend({
  ...phoneStory,
  parameters: { ...phoneStory.parameters, controls: { disable: true } },
});

/** A toast that stays can be closed while the window is open, and the window stays open. */
export const CloseLastingToast = WithLastingToast.extend({
  tags: ['variant'],
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    const message = await screen.findByText('Darbotvarkė atnaujinta');
    await userEvent.click(
      message.closest('[data-sonner-toast]')!.querySelector('[data-close-button]')!,
    );

    await waitFor(() => expect(screen.queryByText('Darbotvarkė atnaujinta')).toBeNull());
    await expect(await screen.findByRole('button', { name: /MIF taryba/ })).toBeVisible();
  },
});

export const NoMeetings = meta.story({
  args: { flow: 'check-in', knownInstitution: true },
  play: openOverlay,
});

export const CompleteMeeting = meta.story({
  args: { flow: 'meeting.complete' },
  play: openOverlay,
});

export const ReportActivity = meta.story({
  args: { flow: 'institution.report', knownInstitution: true },
  play: openOverlay,
});

export const AskRepresentatives = meta.story({
  args: { flow: 'activity.request' },
  play: openOverlay,
});

export const NewMeetingPhone = NewMeeting.extend({
  ...phoneStory,
  parameters: { ...phoneStory.parameters, controls: { disable: true } },
});
