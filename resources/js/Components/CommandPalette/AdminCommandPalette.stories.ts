import { expect, screen, userEvent, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import AdminCommandPalette from './AdminCommandPalette.vue';

const page = (routeName: string, title: string, href: string) => ({ routeName, title, href });

/** Search over pages, actions, records and wiki articles, opened from the top bar or with Ctrl K. */
const meta = preview.meta({
  ...adminPage({
    routeName: 'dashboard',
    apiRoutes: {
      'commandPalette.personalRecords': { data: [
        { id: 'inst-1', kind: 'assigned', title: 'MIF taryba', context: 'VU SA MIF', href: '/mano/institutions/inst-1' },
        { id: 'inst-2', kind: 'followed', title: 'VU Senatas', context: 'VU SA', href: '/mano/institutions/inst-2' },
        { id: 'duty-1', kind: 'duty', title: 'Studentų atstovas', context: 'MIF taryba', href: '/mano/duties/duty-1' },
      ] },
      'knowledgeItems.linkOptions': { data: [] },
    },
  }),
  title: 'Admin/Shell/Command palette',
  component: AdminCommandPalette,
  globals: { surface: 'admin' },
  render: () => ({ template: '<div class="min-h-96" />' }),
});

export default meta;

/** TODO: pin, view and edit buttons sit inside the options, where screen readers cannot reach them; the rows need another structure. */
const buttonsInOptions = { a11y: { config: { rules: [{ id: 'nested-interactive', enabled: false }] } } };

const openPalette = async () => {
  const trigger = await screen.findAllByRole('button', { name: /Ieškoti|Paieška/ });
  await userEvent.click(trigger.find(button => button.offsetParent !== null)!);

  return screen.findByRole('dialog');
};

export const Opened = meta.story({
  parameters: buttonsInOptions,
  play: async () => {
    if (inDocsFrame()) return;

    await openPalette();
    const followed = await screen.findByText('VU Senatas');
    await waitFor(() => expect(followed).toBeVisible());
  },
});

export const Results = meta.story({
  parameters: buttonsInOptions,
  play: async () => {
    if (inDocsFrame()) return;

    await openPalette();
    await userEvent.keyboard('taryb');
    await expect((await screen.findAllByText(/IF taryba/))[0]).toBeVisible();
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

export const ResultsPhone = Results.extend({ ...phoneStory, parameters: { ...phoneStory.parameters, ...buttonsInOptions } });
