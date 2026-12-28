import { expect, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { unitSelectorTenants } from '@/mocks/publicContentFixtures';
import { publicStage } from '@/mocks/publicPageStory';

import MobileNavigation from './MobileNavigation.vue';
import MobileNavRootPanel from './MobileNavRootPanel.vue';
import MobileNavSectionPanel from './MobileNavSectionPanel.vue';
import MobileTenantPanel from './MobileTenantPanel.vue';

/** Full-screen phone menu with quick links, accordion sections and unit switcher. */
const meta = preview.meta({
  title: 'Public/Chrome/Mobile navigation',
  component: MobileNavigation,
  subcomponents: { MobileNavRootPanel, MobileNavSectionPanel, MobileTenantPanel },
  globals: { surface: 'public', ...phoneStory.globals },
  decorators: [publicStage({ pageProps: { tenants: unitSelectorTenants } })],
  parameters: {
    layout: 'fullscreen',
    ...phoneStory.parameters,
    controls: { disable: true, include: [] },
  },
  render: () => ({
    components: { MobileNavigation },
    template: `
      <div class="flex h-16 items-center justify-end border-b border-border bg-background px-5">
        <MobileNavigation />
      </div>
    `,
  }),
});

export default meta;

export const Open = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await userEvent.click(await within(canvasElement).findByRole('button', { name: 'Meniu' }));
    const body = within(document.body);
    await expect(await body.findByRole('dialog')).toBeVisible();
    await expect(await body.findByRole('button', { name: 'VU SA' })).toBeVisible();
  },
});

/** Opens a section accordion and leaves its links visible. */
export const SectionExpanded = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await userEvent.click(await within(canvasElement).findByRole('button', { name: 'Meniu' }));
    const body = within(document.body);
    const trigger = await body.findByRole('button', { name: 'VU SA' });
    await userEvent.click(trigger);

    await expect(trigger).toHaveAttribute('aria-expanded', 'true');
    await expect(await body.findByRole('link', { name: /Kas yra VU SA\?/ })).toBeVisible();
  },
});

/** Opens a section accordion and collapses it back to the root menu. */
export const SectionCollapsed = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await userEvent.click(await within(canvasElement).findByRole('button', { name: 'Meniu' }));
    const body = within(document.body);
    const trigger = await body.findByRole('button', { name: 'VU SA' });
    await userEvent.click(trigger);

    await expect(trigger).toHaveAttribute('aria-expanded', 'true');

    await userEvent.click(trigger);
    await waitFor(() => expect(trigger).toHaveAttribute('aria-expanded', 'false'));
  },
});

export const UnitsPanel = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await userEvent.click(await within(canvasElement).findByRole('button', { name: 'Meniu' }));
    const body = within(document.body);
    const trigger = await body.findByRole('button', { name: 'Padaliniai' });
    await userEvent.click(trigger);

    await expect(trigger).toHaveAttribute('aria-expanded', 'true');
    await expect(
      await body.findByRole('button', { name: /Matematikos ir informatikos fakultete/ }),
    ).toBeVisible();
  },
});
