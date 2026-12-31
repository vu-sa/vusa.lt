import { trans } from 'laravel-vue-i18n';
import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { adminPage, representativeWorkspaces } from '@/mocks/adminPageStory';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { inDocsFrame, openOverlay, OverlayTrigger } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { withPageProps } from '@/mocks/withPageProps';

import { atstovavimas, grouped, pradzia, svetaine, workspaces } from './__tests__/fixtures';
import MobileBottomBar from './MobileBottomBar.vue';
import MobileMenuPanel from './MobileMenuPanel.vue';
import PullToRefresh from './PullToRefresh.vue';
import SectionTabs from './SectionTabs.vue';
import TaskCountBadge from './TaskCountBadge.vue';
import WorkspacePicker from './WorkspacePicker.vue';

/** The bar alone needs a strip, not a phone's height, on the Docs page. */
const phoneBar = {
  ...phoneStory,
  parameters: { docs: { story: { inline: false, height: '80px' } } },
};

/**
 * Mano VU SA navigation shell parts: workspace switcher, section tabs,
 * mobile bottom bar (with the task count), and mobile menu sheet.
 */
const meta = preview.meta({
  title: 'Admin UI/Shell/Navigation',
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
    template:
      '<div class="w-[390px] bg-background text-foreground"><SectionTabs :workspace :active-section /></div>',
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

/** The pane stays open and glides to the hovered workspace, growing or shrinking to its pages. */
export const WorkspacePickerSwitch = meta.story({
  ...WorkspacePickerOpen.input,
  play: async ({ canvasElement }) => {
    await userEvent.hover(within(canvasElement).getByRole('button'));

    const body = within(document.body);
    await userEvent.hover(await body.findByRole('link', { name: 'Rezervacijos' }));
    const pages = await body.findByRole('navigation', { name: 'Rezervacijos' });
    await waitFor(() => expect(pages).toBeVisible());
    const before = pages.getBoundingClientRect();

    await userEvent.hover(body.getByRole('link', { name: /^Mano/ }));
    await expect(await body.findByRole('navigation', { name: 'Mano' })).toBe(pages);
    await waitFor(() => expect(pages.getAnimations()).toHaveLength(0));
    const after = pages.getBoundingClientRect();
    await expect(after.top).toBeLessThan(before.top);
    await expect(after.height).not.toBe(before.height);
  },
});

export const BottomBarPhone = meta.story({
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

export const MenuPhone = meta.story({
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

const taskCount = (overdue: number) =>
  withPageProps({
    ...defaultPageProps(),
    auth: { user: { tasks_count: 4, overdue_tasks_count: overdue, unreadNotificationsCount: 0 } },
  });

const bottomBar = () => ({
  components: { MobileBottomBar },
  setup: () => ({ pradzia }),
  template:
    '<div class="bg-background text-foreground [--shell-bottom-bar:3.5rem]"><MobileBottomBar :active-workspace="pradzia" can-create /></div>',
});

/** Telefono juostoje geltonas skaičius rodo laukiančias užduotis. */
export const TaskCountPendingPhone = meta.story({
  ...phoneBar,
  decorators: [taskCount(0)],
  render: bottomBar,
  tags: ['variant'],
});

/** Vėluojant užduočiai ženklelis lieka geltonas. Ekrano skaitytuvas praneša, kiek užduočių vėluoja. */
export const TaskCountOverduePhone = meta.story({
  ...phoneBar,
  decorators: [taskCount(1)],
  render: bottomBar,
  tags: ['variant'],
});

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

const onStaging = (impersonating: { impersonator_name: string } | null) => ({
  app: { ...defaultPageProps().app, env: 'staging' },
  auth: {
    ...defaultPageProps().auth,
    user: { ...defaultPageProps().auth?.user, isSuperAdmin: !impersonating },
    impersonating,
  },
  staging: {
    isStaging: true,
    filesReadOnly: true,
    sharepointReadOnly: true,
    mailToRequester: true,
  },
});

/** The two toasts a super admin can close; the account menu keeps what they offered. */
export const StagingToasts = meta.story({
  ...wholePage,
  tags: ['variant'],
  parameters: { ...wholePage.parameters, pageProps: onStaging(null) },
  play: async () => {
    if (inDocsFrame()) return;

    await userEvent.click(await screen.findByRole('button', { name: 'Pasirinkti' }));
    await expect(
      await screen.findByRole('dialog', { name: 'Apsimesti nariu' }),
    ).toBeInTheDocument();
    await userEvent.keyboard('{Escape}');
    await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull(), { timeout: 3000 });
    await expect(screen.getByRole('button', { name: 'Pasirinkti' })).toBeInTheDocument();
  },
});

/** The account button names the member you act as, and its menu leads back. */
export const Impersonating = meta.story({
  ...wholePage,
  tags: ['variant'],
  parameters: {
    ...wholePage.parameters,
    pageProps: onStaging({ impersonator_name: 'Jonas Administratorius' }),
    // An open menu hides the page from assistive tech and keeps focus inside, which axe doesn't see.
    a11y: { config: { rules: [{ id: 'aria-hidden-focus', enabled: false }] } },
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await userEvent.click(
      canvasElement.querySelector<HTMLElement>('[data-slot="account-menu-trigger"]')!,
    );
    const back = await screen.findByRole('menuitem', { name: 'Grįžti į savo paskyrą' });
    await waitFor(() => expect(back).toBeVisible());
  },
});

export const WorkspacePickerKeyboard = meta.story({
  ...WorkspacePickerOpen.input,
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const trigger = within(canvasElement).getByRole('button');
    trigger.focus();
    await userEvent.keyboard('{Enter}');
    const workspace = await screen.findByRole('link', { name: /^Mano/ });
    await waitFor(() => expect(document.activeElement).toBe(workspace));

    await userEvent.keyboard('{ArrowRight}');
    const pages = await screen.findByRole('navigation', { name: 'Mano' });
    await waitFor(() => expect(document.activeElement).toBe(within(pages).getAllByRole('link')[0]));
    await userEvent.keyboard('{ArrowLeft}');
    await expect(document.activeElement).toBe(workspace);
  },
});

export const WorkspacePickerHover = meta.story({
  ...WorkspacePickerOpen.input,
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const user = userEvent.setup();
    const trigger = within(canvasElement).getByRole('button');
    const before = document.activeElement;
    await user.hover(trigger);
    await expect(trigger).toHaveAttribute('aria-expanded', 'true');
    await expect(document.activeElement).toBe(before);
    await expect(
      canvasElement.ownerDocument.querySelector('[data-slot="workspace-pages"]'),
    ).toBeNull();

    await user.click(trigger);
    const workspace = await waitFor(() => {
      const link = screen.getByRole('link', { name: 'Rezervacijos' });
      expect(link).toBeVisible();
      return link;
    });
    await user.pointer({ target: workspace });
    const pages = await screen.findByRole('navigation', { name: 'Rezervacijos' });
    await waitFor(() => expect(pages).toBeVisible());
    await expect(trigger).toHaveAttribute('aria-expanded', 'true');
    const [page] = within(pages).getAllByRole('link');
    await user.hover(page!);
    await expect(pages).toBeVisible();
    await user.unhover(page!);
    await expect(trigger).toHaveAttribute('aria-expanded', 'true');
    await waitFor(() => expect(trigger).toHaveAttribute('aria-expanded', 'false'));
    await expect(document.activeElement).toBe(trigger);
  },
});

/** Escape works at once, though a click this soon after a hover open is ignored as part of the same gesture. */
export const WorkspacePickerEscape = meta.story({
  ...WorkspacePickerOpen.input,
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const trigger = within(canvasElement).getByRole('button');
    await userEvent.hover(trigger);
    await expect(trigger).toHaveAttribute('aria-expanded', 'true');
    await screen.findByRole('link', { name: /^Mano/ });
    await userEvent.keyboard('{Escape}');
    await expect(trigger).toHaveAttribute('aria-expanded', 'false');
  },
});

const groupedPicker = (inline: boolean) => () => ({
  components: { WorkspacePicker },
  setup: () => ({ grouped, inset: inline ? 'max(1.5rem, calc(100vw - 37.5rem))' : '1.5rem' }),
  template: `
    <div class="h-[30rem] pt-6" :style="{ paddingLeft: inset }">
      <WorkspacePicker :workspaces="[grouped]" :active-workspace="grouped" />
    </div>
  `,
});

async function previewWorkspacePages(canvasElement: HTMLElement) {
  const trigger = within(canvasElement).getByRole('button');
  trigger.focus();
  await userEvent.keyboard('{Enter}');
  const workspace = await screen.findByRole('link', { name: /^ViSAK/ });
  await waitFor(() => expect(workspace).toBeVisible());
  workspace.focus();
  await userEvent.keyboard('{ArrowRight}');

  return await screen.findByRole('navigation', { name: trans(grouped.label) });
}

export const WorkspacePickerInlinePages = meta.story({
  tags: ['variant'],
  globals: { viewport: { value: 'tablet', isRotated: false } },
  render: groupedPicker(true),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const pages = await previewWorkspacePages(canvasElement);
    const entry = within(pages).getByRole('link', { name: trans('shell.sections.posedziai') });
    entry.focus();
    await userEvent.keyboard('{ArrowRight}');

    const child = await within(pages).findByRole('link', {
      name: trans('shell.sections.darbotvarkes_klausimai'),
    });
    await expect(entry.closest('li')).toContainElement(child);
    await waitFor(() => {
      expect(child.getBoundingClientRect().top).toBeGreaterThanOrEqual(
        entry.getBoundingClientRect().bottom - 2,
      );
      expect(child.getBoundingClientRect().right).toBeLessThanOrEqual(window.innerWidth + 2);
    });
  },
});

export const WorkspacePickerThirdPane = meta.story({
  tags: ['variant'],
  globals: { viewport: { value: 'desktop', isRotated: false } },
  render: groupedPicker(false),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const pages = await previewWorkspacePages(canvasElement);
    const name = trans('shell.menu.stebesena');
    const opener = within(pages).getByRole('link', { name });
    opener.focus();
    await userEvent.keyboard('{ArrowRight}');

    const inner = await screen.findByRole('navigation', { name });
    await expect(getComputedStyle(pages).transitionProperty).toBe('none');
    await expect(getComputedStyle(inner).transitionProperty).toBe('none');
    await waitFor(() => {
      expect(
        within(inner).getByRole('link', { name: trans('shell.sections.padaliniu_apzvalga') }),
      ).toBeVisible();
      expect(
        within(inner).getByRole('link', { name: trans('shell.sections.statistika') }),
      ).toBeVisible();
      expect(inner.getBoundingClientRect().left).toBeGreaterThanOrEqual(
        pages.getBoundingClientRect().right - 2,
      );
      expect(inner.getBoundingClientRect().right).toBeLessThanOrEqual(window.innerWidth + 2);
    });
  },
});

export const ShellScrollPhone = meta.story({
  ...WholeShellPhone.input,
  tags: ['variant'],
  render: () => ({
    template: `
      <div class="min-h-[160vh]">
        <h1 class="u-display text-2xl">Posėdžiai</h1>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const chrome = canvasElement.querySelector<HTMLElement>('[data-slot="shell-chrome"]')!;
    const bottom = canvasElement.querySelector<HTMLElement>('[data-slot="mobile-bottom-bar"]')!;
    const contextBar = canvasElement.querySelector<HTMLElement>(
      '[data-slot="mobile-context-bar"]',
    )!;
    const tabs = canvasElement.querySelector<HTMLElement>('[data-slot="section-tabs"]')!;
    const scroller = canvasElement.querySelector<HTMLElement>('[data-slot="admin-scroll-area"]')!;
    const heading = within(canvasElement).getByRole('heading', { name: 'Posėdžiai' });

    await expect(contextBar).toBeVisible();
    await expect(tabs).not.toBeVisible();
    await expect(bottom).toBeVisible();
    await waitFor(() =>
      expect(parseFloat(scroller.style.getPropertyValue('--shell-chrome-height'))).toBeCloseTo(
        chrome.getBoundingClientRect().height,
        0,
      ),
    );
    const ground = getComputedStyle(chrome).backgroundColor;
    await expect(ground).not.toBe('rgba(0, 0, 0, 0)');
    const chromeTop = chrome.getBoundingClientRect().top;
    const bottomTop = bottom.getBoundingClientRect().top;
    const headingTop = heading.getBoundingClientRect().top;

    scroller.scrollTop = 120;
    await waitFor(() => {
      expect(scroller.scrollTop).toBe(120);
      expect(heading.getBoundingClientRect().top).toBeCloseTo(headingTop - 120, 0);
      expect(chrome.getBoundingClientRect().top).toBeCloseTo(chromeTop, 0);
      expect(bottom.getBoundingClientRect().top).toBeCloseTo(bottomTop, 0);
      expect(getComputedStyle(chrome).backgroundColor).toBe(ground);
      expect(window.scrollY).toBe(0);
    });
  },
});

export const PullToRefreshPhone = meta.story({
  ...phoneBar,
  render: () => ({
    components: { PullToRefresh },
    template: `
      <div class="flex h-24 bg-background">
        <div class="relative flex-1"><PullToRefresh :distance="40" :progress="0.6" is-pulling :is-refreshing="false" /></div>
        <div class="relative flex-1"><PullToRefresh :distance="70" :progress="1" is-pulling :is-refreshing="false" /></div>
        <div class="relative flex-1"><PullToRefresh :distance="0" :progress="0" :is-pulling="false" is-refreshing /></div>
      </div>
    `,
  }),
});

export const ShellWindowScrollReset = meta.story({
  ...WholeShell.input,
  tags: ['variant'],
  render: () => ({
    template: '<label>Pastaba <input class="border" /></label>',
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const chrome = canvasElement.querySelector<HTMLElement>('[data-slot="shell-chrome"]')!;
    await expect(getComputedStyle(chrome).viewTransitionName).toBe('admin-chrome');
    const field = within(canvasElement).getByRole('textbox', { name: 'Pastaba' });
    const root = document.documentElement;
    const { body } = document;
    const rootOverflow = root.style.overflow;
    const bodyOverflow = body.style.overflow;
    const spacer = document.createElement('div');
    spacer.style.height = '100vh';
    spacer.setAttribute('aria-hidden', 'true');

    // Give Chromium the document overflow that iOS can leave after dismissing its keyboard.
    root.style.overflow = 'auto';
    body.style.overflow = 'visible';
    body.append(spacer);
    try {
      field.focus({ preventScroll: true });
      window.scrollTo({ top: 34, behavior: 'instant' });
      await waitFor(() => expect(window.scrollY).toBe(34));

      field.blur();
      await waitFor(() => expect(window.scrollY).toBe(0));
    } finally {
      spacer.remove();
      root.style.overflow = rootOverflow;
      body.style.overflow = bodyOverflow;
    }
  },
});
