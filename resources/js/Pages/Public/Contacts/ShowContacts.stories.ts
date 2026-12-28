import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import {
  directorySearchRoutes,
  directoryTabs,
  institutionTypeTree,
  repRoot,
  withDirectorySettings,
} from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';
import { INSTITUTION_COLLECTION } from '@/Search/public/institutions';

import ShowContacts from './ShowContacts.vue';

type State = 'results' | 'loading' | 'empty';
const page = publicPage({
  component: 'Public/Contacts/ShowContacts',
  pageProps: { tenantSwitchTarget: 'same-page' },
});

/**
 * Visitors use the public contacts directory to find institutions and their contact pages.
 * Use the student representatives directory to search for a person by name.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Contacts/Directory',
  component: ShowContacts as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'inline-radio', options: ['results', 'loading', 'empty'] } },
  args: { state: 'results' },
  render: withDirectorySettings(
    renderPage<{ state: State }>(ShowContacts, {
      props: () => ({
        institutionTypes: institutionTypeTree,
        studentRepTypeSlugs: [repRoot.slug, 'studiju-programu-komitetai', 'tarybos'],
        tabs: directoryTabs,
        activeTab: 'all',
      }),
      apiRoutes: ({ state }) => directorySearchRoutes(INSTITUTION_COLLECTION, state === 'loading'),
    }),
    ({ state }) => ({
      query: { q: state === 'empty' ? 'Povandeniniai šachmatai' : '' },
      storage: { 'institution-search-state': null, 'institution-search-preferences': null },
    }),
  ),
});

export default meta;

export const AllUnits = meta.story();
export const Unit = meta.story({ parameters: { tenant: 'unit' } });
export const Loading = meta.story({ args: { state: 'loading' } });
export const NoMatch = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });
