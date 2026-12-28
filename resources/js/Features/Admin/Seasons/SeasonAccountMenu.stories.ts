import { expect, userEvent, waitFor } from 'storybook/test';
import { onBeforeUnmount } from 'vue';

import preview from '#storybook/preview';
import ShellAccountMenu from '@/Components/Layouts/Shell/ShellAccountMenu.vue';
import { globalProgress } from '@/Composables/useTutorialProgress';
import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { stubApi } from '@/mocks/emptyApi';
import { usePage } from '@/mocks/inertia.storybook';
import { inDocsFrame } from '@/mocks/overlayStory';
import { withPageProps } from '@/mocks/withPageProps';
import type { ActiveSeason } from '@/Types';

import SeasonSettingsButton from './SeasonSettingsButton.vue';
import { useSeasonSettings } from './useSeasonSettings';

const defaults = usePage().props;
const season: ActiveSeason = { key: 'advent', year: 2026, treeLocked: false };
const decorationsSwitch = '[data-preference="seasonal-decorations"]';
const appearanceLink = '[data-slot="appearance-link"]';

const findVisible = (root: HTMLElement, selector: string) =>
  waitFor(async () => {
    const element = root.querySelector<HTMLElement>(selector);
    await expect(element).toBeVisible();
    return element!;
  });

async function openAppearanceMenu(canvasElement: HTMLElement) {
  const { body } = canvasElement.ownerDocument;
  await userEvent.click(await findVisible(canvasElement, '[data-slot="account-menu-trigger"]'));
  await userEvent.click(await findVisible(body, '[data-slot="appearance-settings-trigger"]'));
  await findVisible(body, '[data-slot="accessibility-settings-open"]');
  return body;
}

/** The account menu's appearance submenu opens the same season settings dialog as the fir button beside it. */
const meta = preview.meta({
  title: 'Admin/Seasons/Account menu',
  component: ShellAccountMenu,
  tags: ['seasonal'],
  globals: { surface: 'admin' },
  parameters: {
    docs: { story: { inline: false, height: '520px' } },
    // An open menu hides the page from screen readers and holds focus itself; axe only sees the hidden half.
    a11y: { config: { rules: [{ id: 'aria-hidden-focus', enabled: false }] } },
  },
  render: () => ({
    components: { SeasonSettingsButton, ShellAccountMenu },
    setup() {
      const fetchSpy = stubApi({});
      createUIPreferencesProvider();
      onBeforeUnmount(() => {
        useSeasonSettings().settingsOpen.value = false;
        fetchSpy.mockRestore();
      });
    },
    template:
      '<div class="flex h-[30rem] items-start justify-end gap-2 bg-background p-4 text-foreground"><SeasonSettingsButton /><ShellAccountMenu /></div>',
  }),
});

export default meta;

/** In season: the menu leads to the dialog with the decorations switch and the tree. */
export const InSeason = meta.story({
  decorators: [withPageProps({ ...defaults, season, seasonArchive: null })],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const body = await openAppearanceMenu(canvasElement);
    await findVisible(body, appearanceLink);
    await userEvent.click(await findVisible(body, '[data-slot="season-settings-menu-item"]'));
    const dialog = await findVisible(body, '[data-slot="season-settings-dialog"]');
    await waitFor(() => expect(dialog.contains(body.ownerDocument.activeElement)).toBe(true));
    await findVisible(dialog, '[data-slot="season-settings-tree-link"]');
    const decorations = await findVisible(dialog, decorationsSwitch);
    await expect(decorations).toBeChecked();
    await userEvent.click(decorations);
    await waitFor(() => expect(dialog.querySelector(decorationsSwitch)).not.toBeChecked());
    // While the menu fades out it still takes Escape for itself.
    await waitFor(() => expect(body.querySelector('[role="menu"]')).toBeNull());
    await userEvent.keyboard('{Escape}');
    await waitFor(() =>
      expect(body.querySelector('[data-slot="season-settings-dialog"]')).toBeNull(),
    );
    await waitFor(() =>
      expect(canvasElement.querySelector('[data-slot="season-settings-open"]')).toHaveFocus(),
    );
  },
});

/** After Jan 6: the archive link back to last winter's tree. */
export const AfterTheSeason = meta.story({
  decorators: [withPageProps({ ...defaults, season: null, seasonArchive: { year: 2026 } })],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const body = await openAppearanceMenu(canvasElement);
    await findVisible(body, '[data-slot="season-tree-archive-link"]');
    await expect(body.querySelector(decorationsSwitch)).toBeNull();
    await findVisible(body, appearanceLink);
  },
});

/** Until the appearance page has been opened, its menu items carry a "New" tag. */
export const AppearanceIsNew = meta.story({
  decorators: [withPageProps({ ...defaults, season: null, seasonArchive: null })],
  beforeEach: () => {
    const before = globalProgress.value;
    globalProgress.value = {};
    return () => {
      globalProgress.value = before;
    };
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const body = await openAppearanceMenu(canvasElement);
    await findVisible(body, '[data-slot="appearance-new-badge"]');
  },
});
