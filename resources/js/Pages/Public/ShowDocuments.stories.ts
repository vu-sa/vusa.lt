import { expect, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import {
  directorySearchRoutes,
  documentTypes,
  withDirectorySettings,
} from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';
import { DOCUMENT_COLLECTION } from '@/Search/public/documents';

import ShowDocuments from './ShowDocuments.vue';

const states = [
  'results',
  'pinned',
  'summaries',
  'compact',
  'expired',
  'onlyExpired',
  'empty',
  'loading',
] as const;
type State = (typeof states)[number];
const queries: Partial<Record<State, string>> = {
  empty: 'Povandeniniai šachmatai',
  pinned: 'tvarkos',
  expired: 'tvarkos aprašas',
  onlyExpired: 'konsultacijų tvarkos',
};
const importantContentTypes = ['Aprašas', 'Nutarimas'];
const page = publicPage({
  component: 'Public/ShowDocuments',
  pageProps: {
    tenantSwitchTarget: 'same-page',
    importantContentTypes,
    hasDocumentRecommendations: true,
  },
});

/**
 * Visitors use this directory to search published documents, browse recommendations and filter the results.
 * Use site search when the answer might be in a news article or regular page.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Search/Documents',
  component: ShowDocuments as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'select', options: states } },
  args: { state: 'results' },
  render: withDirectorySettings(
    renderPage<{ state: State }>(ShowDocuments, {
      props: () => ({ allContentTypes: documentTypes, importantContentTypes }),
      apiRoutes: ({ state }) =>
        directorySearchRoutes(DOCUMENT_COLLECTION, state === 'loading', {
          summaries: state === 'summaries',
        }),
    }),
    ({ state }) => ({
      query: { q: queries[state] ?? '' },
      storage: {
        'document-search-state': null,
        'document-search-preferences': {
          viewMode: state === 'compact' ? 'compact' : 'list',
          recentSearches: [],
        },
      },
    }),
  ),
});

export default meta;

export const Results = meta.story();
Results.test('reports the selected document type', async ({ canvasElement }) => {
  const button = await within(canvasElement).findByRole('button', { name: 'Aprašas' });
  await expect(button).toHaveAttribute('aria-pressed', 'false');
  await userEvent.click(button);
  await expect(button).toHaveAttribute('aria-pressed', 'true');
});
/** Three documents an administrator recommends for this search. */
export const SeveralPinned = meta.story({ args: { state: 'pinned' } });
export const WithSummaries = meta.story({ args: { state: 'summaries' } });
export const Compact = meta.story({ args: { state: 'compact' } });
/** Expired documents also match: their number is offered beside the count, and one click brings them in. */
export const HiddenExpired = meta.story({ args: { state: 'expired' } });
HiddenExpired.test('shows the expired documents on request', async ({ canvasElement }) => {
  const canvas = within(canvasElement);
  const expired = 'Ankstesnis konsultacijų tvarkos aprašas';
  const reveal = await canvas.findByRole('button', { name: /negaliojan|no longer valid/i });
  await expect(canvasElement).not.toHaveTextContent(expired);

  await userEvent.click(reveal);
  await waitFor(() => expect(canvasElement).toHaveTextContent(expired));
  await expect(canvasElement.querySelector('[data-slot="show-expired-documents"]')).toBeNull();
});
/** Nothing valid matches, so the hint is the only way to the expired one. */
export const OnlyExpired = meta.story({ args: { state: 'onlyExpired' } });
export const NoMatch = meta.story({ args: { state: 'empty' } });
export const Loading = meta.story({ args: { state: 'loading' } });
export const Phone = meta.story({ ...phoneStory });
