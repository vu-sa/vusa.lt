import type { Decorator, Meta, StoryObj } from '@storybook/vue3-vite';
import { expect, userEvent, waitFor } from 'storybook/test';

import ShellAccountMenu from '@/Components/Layouts/Shell/ShellAccountMenu.vue';
import { usePage } from '@/mocks/inertia.storybook';

const defaults = usePage().props;

const withPage = (extra: Record<string, unknown>): Decorator => (story) => {
  usePage.mockImplementation(() => ({ props: { ...defaults, ...extra } }));
  return story();
};

const meta: Meta = {
  title: 'Seasons/Account menu',
  globals: { surface: 'admin' },
  render: () => ({
    components: { ShellAccountMenu },
    template: '<div class="flex h-[30rem] justify-end bg-background p-4 text-foreground"><ShellAccountMenu /></div>',
  }),
  // Opens the menu and its appearance submenu, where the season lives.
  play: async ({ canvasElement }) => {
    await userEvent.click(canvasElement.querySelector<HTMLElement>('[data-slot="account-menu-trigger"]')!);
    const trigger = await waitFor(() => {
      const found = document.body.querySelector<HTMLElement>('[data-slot="appearance-settings-trigger"]');
      expect(found).not.toBeNull();
      return found!;
    });
    await userEvent.click(trigger);
    await waitFor(() => expect(document.body.querySelector('[data-slot="accessibility-settings-open"]')).not.toBeNull());
  },
};

export default meta;
type Story = StoryObj;

/** In season: the decorations switch, the snow-and-sky switch and the tree. */
export const InSeason: Story = {
  decorators: [withPage({ season: { key: 'advent', year: 2026, treeLocked: false } })],
};

/** After Jan 6: only the way back to last winter's tree. */
export const AfterTheSeason: Story = {
  decorators: [withPage({ season: null, seasonArchive: { year: 2026 } })],
};
