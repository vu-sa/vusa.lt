import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { directorySearchRoutes, documentTypes, withDirectorySettings } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';
import { DOCUMENT_COLLECTION } from '@/Search/public/documents';

import ShowDocuments from './ShowDocuments.vue';

const states = ['results', 'pinned', 'summaries', 'compact', 'empty', 'loading'] as const;
type State = typeof states[number];
const importantContentTypes = ['Aprašas', 'Nutarimas'];
const page = publicPage({
  component: 'Public/ShowDocuments',
  pageProps: { tenantSwitchTarget: 'same-page', importantContentTypes, hasDocumentRecommendations: true },
});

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
      apiRoutes: ({ state }) => directorySearchRoutes(DOCUMENT_COLLECTION, state === 'loading', { summaries: state === 'summaries' }),
    }),
    ({ state }) => ({
      query: { q: state === 'empty' ? 'Povandeniniai šachmatai' : state === 'pinned' ? 'tvarkos' : '' },
      storage: {
        'document-search-state': null,
        'document-search-preferences': { viewMode: state === 'compact' ? 'compact' : 'list', recentSearches: [] },
      },
    }),
  ),
});

export default meta;

export const Results = meta.story();
/** Three documents an administrator recommends for this search. */
export const SeveralPinned = meta.story({ args: { state: 'pinned' } });
export const WithSummaries = meta.story({ args: { state: 'summaries' } });
export const Compact = meta.story({ args: { state: 'compact' } });
export const NoMatch = meta.story({ args: { state: 'empty' } });
export const Loading = meta.story({ args: { state: 'loading' } });
export const Phone = meta.story({ ...phoneStory });
