import type { Decorator } from '@storybook/vue3-vite';
import { expect, userEvent, waitFor, within } from 'storybook/test';
import { defineComponent, onBeforeUnmount } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { unitSelectorTenants } from '@/mocks/publicContentFixtures';
import { publicStage } from '@/mocks/publicPageStory';

import PadalinysSelector from './PadalinysSelector.vue';

const listModeOnly: Decorator = () => {
  const ListModeStage = defineComponent({
    setup(_, { slots }) {
      // Pin list view so the map branch never requests external CARTO tiles.
      localStorage.setItem('padalinysSelectorViewMode', 'list');
      onBeforeUnmount(() => {
        localStorage.removeItem('padalinysSelectorViewMode');
      });

      return () => slots.default?.();
    },
  });

  return { components: { ListModeStage }, template: '<ListModeStage><story /></ListModeStage>' };
};

/** Unit switcher popover in list mode (map mode loads external CARTO tiles and is not exercised here). */
const meta = preview.meta({
  title: 'Public/Chrome/Unit selector',
  component: PadalinysSelector,
  globals: { surface: 'public' },
  decorators: [listModeOnly, publicStage({ pageProps: { tenants: unitSelectorTenants } })],
  argTypes: {
    size: { control: 'inline-radio', options: ['small', 'medium'] },
    mainTenantLabel: { control: 'text' },
  },
  args: {
    size: 'medium',
    mainTenantLabel: 'Padaliniai',
  },
  parameters: {
    controls: { include: ['size', 'mainTenantLabel'] },
  },
  render: (args) => ({
    components: { PadalinysSelector },
    setup: () => ({ args }),
    template:
      '<div class="p-6"><PadalinysSelector :key="args.mainTenantLabel" :size="args.size" :main-tenant-label="args.mainTenantLabel" /></div>',
  }),
});

export default meta;

export const Closed = meta.story();

export const Open = meta.story({
  parameters: {
    docs: { story: { inline: false, height: '480px' } },
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await userEvent.click(await within(canvasElement).findByRole('button', { name: 'Padaliniai' }));
    const body = within(document.body);
    await expect(await body.findByRole('button', { name: 'Sąrašas' })).toBeVisible();
    await expect(
      await body.findByRole('button', { name: /Matematikos ir informatikos fakultete/ }),
    ).toBeVisible();
  },
});

export const HoverAndFocus = meta.story({
  ...Open.input,
  tags: ['variant'],
  decorators: [
    () => ({
      template:
        '<div><story /><button type="button" class="ml-[26rem]">Kitas valdiklis</button></div>',
    }),
  ],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const user = userEvent.setup();
    const canvas = within(canvasElement);
    const trigger = canvas.getByRole('button', { name: 'Padaliniai' });
    const outside = canvas.getByRole('button', { name: 'Kitas valdiklis' });
    outside.focus();
    await user.hover(trigger);
    const list = await within(document.body).findByRole('button', { name: 'Sąrašas' });
    await expect(document.activeElement).toBe(outside);

    await user.pointer({ target: list });
    await expect(trigger).toHaveAttribute('aria-expanded', 'true');
    list.focus();
    await expect(document.activeElement).toBe(list);

    await user.pointer({ target: outside });
    outside.focus();
    await expect(trigger).toHaveAttribute('aria-expanded', 'true');
    await waitFor(() => expect(trigger).toHaveAttribute('aria-expanded', 'false'));
    await waitFor(() => expect(list).not.toBeInTheDocument());
    await expect(document.activeElement).toBe(outside);
  },
});
