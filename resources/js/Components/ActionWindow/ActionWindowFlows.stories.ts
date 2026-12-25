import { expect, screen, userEvent } from 'storybook/test';

import preview from '#storybook/preview';
import { everyWorkspace } from '@/mocks/adminPageStory';
import { actionWindowRoutes } from '@/mocks/adminToolFixtures';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame, openOverlay } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { createActionWindowProvider, type OpenOptions } from '@/Composables/useActionWindow';
import { Button } from '@/Components/ui/button';

import ActionWindow from './ActionWindow.vue';

interface Args {
  flow: NonNullable<OpenOptions['flow']>;
  knownInstitution: boolean;
}

/** The real flows with answered requests: choose a flow, open it and click through. */
const meta = preview.type<{ args: Args }>().meta({
  ...sheetForm({ apiRoutes: actionWindowRoutes, pageProps: { adminNavigation: { workspaces: everyWorkspace } } }),
  title: 'Admin/Action window/Flows',
  component: ActionWindow,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' }, docs: { story: { inline: false, height: '640px' } } },
  argTypes: {
    flow: { control: 'select', options: ['meeting.create', 'check-in', 'meeting.complete', 'institution.report', 'activity.request'] },
    knownInstitution: { control: 'boolean', description: 'Opened from an institution: skips the first step of a meeting, a check-in or a report' },
  },
  args: { flow: 'meeting.create', knownInstitution: false },
  render: args => ({
    components: { ActionWindow, Button },
    setup() {
      const actionWindow = createActionWindowProvider();
      const open = () => actionWindow.open({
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

const choose = async (name: RegExp) => userEvent.click(await screen.findByRole('button', { name }));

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
    await expect(await screen.findByRole('button', { name: 'Fiksuoti posėdį' })).toBeEnabled();
  },
});

export const NoMeetings = meta.story({ args: { flow: 'check-in', knownInstitution: true }, play: openOverlay });

export const CompleteMeeting = meta.story({ args: { flow: 'meeting.complete' }, play: openOverlay });

export const ReportActivity = meta.story({ args: { flow: 'institution.report', knownInstitution: true }, play: openOverlay });

export const AskRepresentatives = meta.story({ args: { flow: 'activity.request' }, play: openOverlay });

export const NewMeetingPhone = NewMeeting.extend({ ...phoneStory, parameters: { ...phoneStory.parameters, controls: { disable: true } } });
