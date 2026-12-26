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

const defaults = usePage().props;
const season: ActiveSeason = { key: 'advent', year: 2026, treeLocked: false };
const decorationsSwitch = '[data-preference="seasonal-decorations"]';
const appearanceLink = '[data-slot="appearance-link"]';

const findVisible = (root: HTMLElement, selector: string) => waitFor(async () => {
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

/** Advent season settings inside the admin account menu's appearance submenu. */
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
    components: { ShellAccountMenu },
    setup() {
      const fetchSpy = stubApi({});
      createUIPreferencesProvider();
      onBeforeUnmount(() => fetchSpy.mockRestore());
    },
    template: '<div class="flex h-[30rem] justify-end bg-background p-4 text-foreground"><ShellAccountMenu /></div>',
  }),
});

export default meta;

/** In season: decorations switch and link to the tree. */
export const InSeason = meta.story({
  decorators: [withPageProps({ ...defaults, season, seasonArchive: null })],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const body = await openAppearanceMenu(canvasElement);
    const decorations = await findVisible(body, decorationsSwitch);
    await findVisible(body, appearanceLink);
    await findVisible(body, '[data-slot="season-tree-link"]');
    await expect(decorations).toHaveAttribute('aria-checked', 'true');
    await userEvent.click(decorations);
    await waitFor(() => expect(body.querySelector(decorationsSwitch)).toHaveAttribute('aria-checked', 'false'));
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
