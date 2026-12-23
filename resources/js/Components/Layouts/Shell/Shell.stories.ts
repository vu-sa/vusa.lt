import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { withPageProps } from '@/mocks/withPageProps';

import MobileBottomBar from './MobileBottomBar.vue';
import MobileMenuPanel from './MobileMenuPanel.vue';
import SectionTabs from './SectionTabs.vue';
import WorkspacePicker from './WorkspacePicker.vue';
import { atstovavimas, pradzia, rezervacijos, section, workspace } from './__tests__/fixtures';

const svetaine = workspace('svetaine', ['puslapiai', 'naujienos', 'kalendorius', 'baneriai', 'dokumentai', 'darbotvarkes_klausimai']
  .map(key => section(key, `${key}.index`)));

const workspaces = [pradzia, atstovavimas, rezervacijos, svetaine];

/**
 * Mano VU SA navigation shell parts: workspace switcher, section tabs (including task count badges),
 * mobile bottom bar, and mobile menu sheet.
 */
const meta = preview.meta({
  title: 'Admin/Layouts/Shell',
  component: SectionTabs,
  subcomponents: { WorkspacePicker, MobileBottomBar, MobileMenuPanel },
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' }, layout: 'fullscreen' },
});

export default meta;

export const SectionTabsRow = meta.story({
  render: () => ({
    components: { SectionTabs },
    setup: () => ({ workspace: svetaine, activeSection: svetaine.sections[1] }),
    template: '<div class="w-[390px] bg-background text-foreground"><SectionTabs :workspace :active-section /></div>',
  }),
});

export const WorkspacePickerOpen = meta.story({
  render: () => ({
    components: { WorkspacePicker },
    setup: () => ({ workspaces, activeWorkspace: atstovavimas }),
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

    await expect(await body.findByRole('navigation', { name: 'Rezervacijos' })).toBeVisible();
  },
});

export const MobileBottomBarStory = meta.story({
  name: 'MobileBottomBar',
  globals: { viewport: { value: 'phone', isRotated: false } },
  render: () => ({
    components: { MobileBottomBar },
    setup: () => ({ activeWorkspace: atstovavimas, activeSection: atstovavimas.sections[1] }),
    template: `
      <div class="w-[390px] bg-background text-foreground [--shell-bottom-bar:3.5rem]">
        <MobileBottomBar :active-workspace :active-section can-create />
      </div>
    `,
  }),
});

export const MobileMenu = meta.story({
  globals: { viewport: { value: 'phone', isRotated: false } },
  render: () => ({
    components: { MobileMenuPanel },
    setup: () => ({ workspaces, activeWorkspace: atstovavimas, activeSection: atstovavimas.sections[1] }),
    template: '<MobileMenuPanel :open="true" :workspaces :active-workspace :active-section show-all-sections />',
  }),
});

const taskTabsRender = () => ({
  components: { SectionTabs },
  setup: () => ({ workspace: pradzia, activeSection: pradzia.sections[0] }),
  template: '<div class="w-[390px] bg-background text-foreground"><SectionTabs :workspace :active-section /></div>',
});

/** Pending tasks count on the Užduotys tab — `attention` while none is late. */
export const TaskBadgePending = meta.story({
  decorators: [withPageProps({ auth: { user: { tasks_count: 4, overdue_tasks_count: 0 } } })],
  render: taskTabsRender,
});

/** One late task turns the count `danger` and adds an icon so colour is not the only cue. */
export const TaskBadgeOverdue = meta.story({
  decorators: [withPageProps({ auth: { user: { tasks_count: 4, overdue_tasks_count: 1 } } })],
  render: taskTabsRender,
});
