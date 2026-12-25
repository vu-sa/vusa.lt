import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { categoryInstitutions, directoryTabs, unitType } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ShowContactCategory from './ShowContactCategory.vue';

type State = 'units' | 'empty';
const page = publicPage({ component: 'Public/Contacts/ShowContactCategory', pageProps: { tenantSwitchTarget: 'same-page' } });

const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Contacts/Category',
  component: ShowContactCategory as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'inline-radio', options: ['units', 'empty'] } },
  args: { state: 'units' },
  render: renderPage<{ state: State }>(ShowContactCategory, {
    props: ({ state }) => ({ institutions: state === 'units' ? categoryInstitutions : [], type: unitType, tabs: directoryTabs, activeTab: unitType.slug }),
  }),
});

export default meta;

export const Units = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });
