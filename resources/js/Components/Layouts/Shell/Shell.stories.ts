import { expect, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { adminPage, representativeWorkspaces } from '@/mocks/adminPageStory';
import { openOverlay, OverlayTrigger } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { withPageProps } from '@/mocks/withPageProps';

import MobileBottomBar from './MobileBottomBar.vue';
import MobileMenuPanel from './MobileMenuPanel.vue';
import SectionTabs from './SectionTabs.vue';
import TaskCountBadge from './TaskCountBadge.vue';
import WorkspacePicker from './WorkspacePicker.vue';
import { atstovavimas, pradzia, svetaine, workspaces } from './__tests__/fixtures';

/** The bar alone needs a strip, not a phone's height, on the Docs page. */
const phoneBar = { ...phoneStory, parameters: { docs: { story: { inline: false, height: '80px' } } } };

/**
 * Mano VU SA navigation shell parts: workspace switcher, section tabs,
 * mobile bottom bar (with the task count), and mobile menu sheet.
 */
const meta = preview.meta({
  title: 'Admin/Shell/Navigation',
  component: SectionTabs,
  subcomponents: { WorkspacePicker, MobileBottomBar, MobileMenuPanel, TaskCountBadge },
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
});

export default meta;

export const SectionTabsRow = meta.story({
  render: () => ({
    components: { SectionTabs },
    setup() {
      const workspace = svetaine;
      const activeSection = svetaine.sections[1];

      return { workspace, activeSection };
    },
    template: '<div class="w-[390px] bg-background text-foreground"><SectionTabs :workspace :active-section /></div>',
  }),
});

export const WorkspacePickerOpen = meta.story({
  render: () => ({
    components: { WorkspacePicker },
    setup() {
      const activeWorkspace = atstovavimas;

      return { workspaces, activeWorkspace };
    },
    template: `
      <div class="h-[28rem] bg-background p-6 text-foreground">
        <WorkspacePicker :workspaces :active-workspace show-all-sections />
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    await userEvent.hover(within(canvasElement).getByRole('button'));

    const body = within(document.body);
    await userEvent.hover(await body.findByRole('link', { name: 'Rezervacijos' }));

    // The pages fade in.
    const pages = await body.findByRole('navigation', { name: 'Rezervacijos' });
    await waitFor(() => expect(pages).toBeVisible());
  },
});

/** Another workspace fades its own pages in beside it, while the old pane fades out where it stood. */
export const WorkspacePickerSwitch = meta.story({
  ...WorkspacePickerOpen.input,
  play: async ({ canvasElement }) => {
    await userEvent.hover(within(canvasElement).getByRole('button'));

    const body = within(document.body);
    await userEvent.hover(await body.findByRole('link', { name: 'Rezervacijos' }));
    const old = await body.findByRole('navigation', { name: 'Rezervacijos' });
    const { top } = old.style;

    await userEvent.hover(body.getByRole('link', { name: /^Mano/ }));
    const pages = await body.findByRole('navigation', { name: 'Mano' });
    await expect(pages).not.toBe(old);
    await expect(old.style.top).toBe(top);
    await waitFor(() => expect(old).not.toBeInTheDocument());
    await waitFor(() => expect(pages).toBeVisible());
  },
});

export const MobileBottomBarStory = meta.story({
  name: 'MobileBottomBar',
  ...phoneBar,
  render: () => ({
    components: { MobileBottomBar },
    setup() {
      const activeWorkspace = atstovavimas;
      const activeSection = atstovavimas.sections[1];

      return { activeWorkspace, activeSection };
    },
    template: `
      <div class="bg-background text-foreground [--shell-bottom-bar:3.5rem]">
        <MobileBottomBar :active-workspace :active-section can-create />
      </div>
    `,
  }),
});

export const MobileMenu = meta.story({
  ...phoneStory,
  play: openOverlay,
  render: () => ({
    components: { MobileMenuPanel, OverlayTrigger },
    setup() {
      const activeWorkspace = atstovavimas;
      const activeSection = atstovavimas.sections[1];

      return { workspaces, activeWorkspace, activeSection };
    },
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Meniu">
        <MobileMenuPanel :open :workspaces :active-workspace :active-section @update:open="setOpen" />
      </OverlayTrigger>
    `,
  }),
});

const taskCount = (overdue: number) => withPageProps({
  ...defaultPageProps(),
  auth: { user: { tasks_count: 4, overdue_tasks_count: overdue, unreadNotificationsCount: 0 } },
});

const bottomBar = () => ({
  components: { MobileBottomBar },
  setup: () => ({ pradzia }),
  template: '<div class="bg-background text-foreground [--shell-bottom-bar:3.5rem]"><MobileBottomBar :active-workspace="pradzia" can-create /></div>',
});

/** The phone bar counts waiting tasks: `attention` while none is late. */
export const TaskCountPending = meta.story({ ...phoneBar, decorators: [taskCount(0)], render: bottomBar });

/** One late task turns the count `danger` and adds an icon, so colour is not the only cue. */
export const TaskCountOverdue = meta.story({ ...phoneBar, decorators: [taskCount(1)], render: bottomBar });

const wholePage = {
  ...adminPage({ routeName: 'meetings.index' }),
  render: () => ({ template: '<h1 class="u-display text-2xl">Posėdžiai</h1>' }),
};

/** The whole shell around a page, with every workspace. */
export const WholeShell = meta.story(wholePage);

/** The same page for a student representative on a phone. */
export const WholeShellPhone = meta.story({
  ...wholePage,
  globals: phoneStory.globals,
  parameters: {
    ...wholePage.parameters,
    ...phoneStory.parameters,
    pageProps: { adminNavigation: { workspaces: representativeWorkspaces } },
  },
});
