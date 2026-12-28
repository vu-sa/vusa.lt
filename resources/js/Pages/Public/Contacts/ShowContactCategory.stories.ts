import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import {
  categoryInstitutions,
  directoryTabs,
  pkpInstitutions,
  pkpType,
  unitType,
} from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ShowContactCategory from './ShowContactCategory.vue';

type State = 'units' | 'projects' | 'empty';
const page = publicPage({
  component: 'Public/Contacts/ShowContactCategory',
  pageProps: { tenantSwitchTarget: 'same-page' },
});

/**
 * Visitors use this Contacts page to browse a category such as units or projects.
 * Use the searchable contacts directory to find an institution by name.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Contacts/Category',
  component: ShowContactCategory as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'inline-radio', options: ['units', 'projects', 'empty'] } },
  args: { state: 'units' },
  render: renderPage<{ state: State }>(ShowContactCategory, {
    props: ({ state }) => {
      const type = state === 'projects' ? pkpType : unitType;
      const institutions = { units: categoryInstitutions, projects: pkpInstitutions, empty: [] }[
        state
      ];

      return { institutions, type, tabs: directoryTabs, activeTab: type.slug };
    },
  }),
});

export default meta;

export const Units = meta.story();
/** Programmes, clubs and projects keep their descriptions. */
export const Projects = meta.story({ args: { state: 'projects' } });
export const Empty = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });
