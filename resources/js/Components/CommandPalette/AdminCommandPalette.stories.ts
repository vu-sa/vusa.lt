import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import AdminCommandPalette from './AdminCommandPalette.vue';

/** Search over pages, actions, records and wiki articles, opened from the top bar or with Ctrl K. */
const meta = preview.meta({
  ...adminPage({
    routeName: 'dashboard',
    apiRoutes: {
      'commandPalette.personalRecords': {
        data: [
          {
            id: 'inst-1',
            kind: 'assigned',
            title: 'MIF taryba',
            context: 'VU SA MIF',
            href: '/mano/institutions/inst-1',
          },
          {
            id: 'inst-2',
            kind: 'followed',
            title: 'VU Senatas',
            context: 'VU SA',
            href: '/mano/institutions/inst-2',
          },
          {
            id: 'duty-1',
            kind: 'duty',
            title: 'Studentų atstovas',
            context: 'MIF taryba',
            href: '/mano/duties/duty-1',
          },
        ],
      },
      'commandPalette.records': {
        data: {
          groups: [
            {
              key: 'institutionTypes',
              items: [
                {
                  id: '1',
                  title: 'Fakulteto taryba',
                  alt: 'Faculty council',
                  url: '/mano/institutionTypes/1',
                },
              ],
            },
          ],
        },
      },
      'knowledgeItems.linkOptions': { data: [] },
    },
  }),
  title: 'Admin UI/Shell/Command palette',
  component: AdminCommandPalette,
  globals: { surface: 'admin' },
  render: () => ({ template: '<div class="min-h-96" />' }),
});

export default meta;

const openPalette = async () => {
  const trigger = await screen.findAllByRole('button', { name: /Ieškoti|Paieška/ });
  await userEvent.click(trigger.find((button) => button.offsetParent !== null)!);

  return screen.findByRole('dialog');
};

/** Šis pavyzdys atveria paletę ir dokumentacijos rėmelyje, kad būtų matomas jos pradinis turinys. */
export const Opened = meta.story({
  play: async () => {
    await openPalette();
    const followed = await screen.findByText('VU Senatas');
    await waitFor(() => expect(followed).toBeVisible());
  },
});

export const Results = meta.story({
  play: async () => {
    if (inDocsFrame()) return;

    await openPalette();
    await userEvent.keyboard('taryb');
    await expect((await screen.findAllByText(/IF taryba/))[0]).toBeVisible();
    await expect(await screen.findByText('Fakulteto taryba')).toBeVisible();
  },
});

/** Arrow right reaches a row's own buttons, and pressing one does not open the row. */
export const PinByKeyboard = meta.story({
  play: async () => {
    if (inDocsFrame()) return;

    const dialog = await openPalette();
    const pin = (await within(dialog).findAllByRole('button', { name: 'Prisegti' }))[0]!;
    pin.closest<HTMLElement>('[role="row"]')!.focus();
    await userEvent.keyboard('{ArrowRight}');
    await expect(pin).toHaveFocus();
    await userEvent.keyboard('{ArrowLeft}');
    await expect(pin.closest('[role="row"]')).toHaveFocus();
    await userEvent.keyboard('{ArrowRight} ');
    const unpin = (await within(dialog).findAllByRole('button', { name: 'Atsegti' }))[0];
    await waitFor(() => expect(unpin).toBeVisible());
  },
});

export const NothingFound = meta.story({
  play: async () => {
    if (inDocsFrame()) return;

    await openPalette();
    await userEvent.keyboard('qqqq');
    await expect(await screen.findByText(/Nieko nerasta|nerasta/i)).toBeVisible();
  },
});

export const ResultsPhone = Results.extend({ ...phoneStory });
