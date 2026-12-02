import { expect, userEvent, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import ShellAccountMenu from '@/Components/Layouts/Shell/ShellAccountMenu.vue';
import { usePage } from '@/mocks/inertia.storybook';
import { withPageProps } from '@/mocks/withPageProps';

const defaults = usePage().props;

/** Advent season settings inside the admin account menu's appearance submenu. */
const meta = preview.meta({
  title: 'Admin/Seasons/Account menu',
  component: ShellAccountMenu,
  tags: ['seasonal'],
  globals: { surface: 'admin' },
  render: () => ({
    components: { ShellAccountMenu },
    template: '<div class="flex h-[30rem] justify-end bg-background p-4 text-foreground"><ShellAccountMenu /></div>',
  }),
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
});

export default meta;

/** In season: decorations switch, snow-and-sky switch, and link to the tree. */
export const InSeason = meta.story({
  decorators: [withPageProps({ ...defaults, season: { key: 'advent', year: 2026, treeLocked: false } })],
});

/** After Jan 6: only the archive link back to last winter's tree. */
export const AfterTheSeason = meta.story({
  decorators: [withPageProps({ ...defaults, season: null, seasonArchive: { year: 2026 } })],
});
