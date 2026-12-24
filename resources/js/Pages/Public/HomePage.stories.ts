import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import {
  homeContent,
  homeResolvedParts,
  partnerBanners,
  unitHomeContent,
  unitHomeResolvedParts,
} from '@/mocks/publicContentFixtures';
import { publicTenants } from '@/mocks/publicPageProps';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import HomePage from './HomePage.vue';

type State = 'central' | 'unit';

const page = publicPage({ component: 'Public/HomePage' });

/** Public homepage composed through `RichContentParser` inside the real `PublicLayout`. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Pages/Home',
  component: HomePage as Component,
  globals: { surface: 'public' },
  argTypes: {
    state: { control: 'inline-radio', options: ['central', 'unit'] },
  },
  args: { state: 'central' },
  parameters: {
    ...page.parameters,
    controls: { include: ['state'] },
  },
  render: renderPage<{ state: State }>(HomePage, {
    props: ({ state }) => (state === 'unit'
      ? {
          heading: 'Vilniaus universiteto Studentų atstovybė Matematikos ir informatikos fakultete',
          content: unitHomeContent,
          resolvedParts: unitHomeResolvedParts,
        }
      : {
          heading: 'Vilniaus universiteto Studentų atstovybė',
          content: homeContent,
          resolvedParts: homeResolvedParts,
        }),
  }),
});

export default meta;

export const Central = meta.story();

export const UnitSite = meta.story({
  args: { state: 'unit' },
  parameters: { tenant: 'unit' },
});

export const WithPartnerBanners = meta.story({
  parameters: {
    pageProps: {
      tenant: { ...publicTenants.central, banners: partnerBanners },
    },
  },
});

export const Phone = meta.story({ ...phoneStory });
