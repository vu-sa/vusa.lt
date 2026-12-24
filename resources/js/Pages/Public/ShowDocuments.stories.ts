import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { directorySearchRoutes, documentTypes, withDirectorySettings } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';
import { DOCUMENT_COLLECTION } from '@/Search/public/documents';

import ShowDocuments from './ShowDocuments.vue';

type State = 'results' | 'compact' | 'empty' | 'loading';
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
  argTypes: { state: { control: 'inline-radio', options: ['results', 'compact', 'empty', 'loading'] } },
  args: { state: 'results' },
  render: withDirectorySettings(
    renderPage<{ state: State }>(ShowDocuments, {
      props: () => ({ allContentTypes: documentTypes, importantContentTypes, hasDocumentRecommendations: true }),
      apiRoutes: ({ state }) => directorySearchRoutes(DOCUMENT_COLLECTION, state === 'loading'),
    }),
    ({ state }) => ({
      query: { q: state === 'empty' ? 'Povandeniniai šachmatai' : '' },
      storage: {
        'document-search-state': null,
        'document-search-preferences': { viewMode: state === 'compact' ? 'compact' : 'list', recentSearches: [] },
      },
    }),
  ),
});

export default meta;

export const Results = meta.story();
export const Compact = meta.story({ args: { state: 'compact' } });
export const NoMatch = meta.story({ args: { state: 'empty' } });
export const Loading = meta.story({ args: { state: 'loading' } });
export const Phone = meta.story({ ...phoneStory });
