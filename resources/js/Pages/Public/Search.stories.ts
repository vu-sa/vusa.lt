import { expect, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { directorySearchRoutes, withDirectorySettings } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import Search from './Search.vue';

type State = 'mixed' | 'documentsOnly' | 'empty' | 'loading';
const page = publicPage({
  component: 'Public/Search',
  pageProps: { tenantSwitchTarget: 'same-page' },
});

/**
 * Visitors use site search to find matching content across the public site.
 * Use the documents directory when document-specific filters are needed.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Search/Site search',
  component: Search as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: {
    state: { control: 'inline-radio', options: ['mixed', 'documentsOnly', 'empty', 'loading'] },
  },
  args: { state: 'mixed' },
  render: withDirectorySettings(
    renderPage<{ state: State }>(Search, {
      props: ({ state }) => ({
        initialQuery: state === 'empty' ? 'Povandeniniai šachmatai' : 'studijų',
      }),
      apiRoutes: ({ state }) => directorySearchRoutes('all', state === 'loading'),
    }),
    ({ state }) => ({
      storage: {
        'public-search-collections': state === 'documentsOnly' ? ['documents'] : [],
        'public-search-recent': [],
      },
    }),
  ),
});

export default meta;

export const MixedResults = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await expect(
      await canvas.findByRole('link', { name: /Studijų dirbtuvėse studentai/ }),
    ).toBeVisible();
    const documents = await canvas.findByRole('button', { name: /^Dokumentai\b/ });
    await userEvent.click(documents);
    await expect(
      await canvas.findByRole('link', { name: /Studijų kokybės tarybos posėdžio protokolas/ }),
    ).toBeVisible();
    await waitFor(() =>
      expect(canvas.queryByRole('link', { name: /Studijų dirbtuvėse studentai/ })).toBeNull(),
    );
    await userEvent.click(documents);
    await expect(
      await canvas.findByRole('link', { name: /Studijų dirbtuvėse studentai/ }),
    ).toBeVisible();
  },
});
export const DocumentsOnly = meta.story({ args: { state: 'documentsOnly' } });
export const NoMatch = meta.story({ args: { state: 'empty' } });
export const Loading = meta.story({ args: { state: 'loading' } });
export const Phone = meta.story({ ...phoneStory });
