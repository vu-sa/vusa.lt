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

import HomePage from './HomePage.vue';

interface HomeArgs {
  heading: string;
  content: typeof homeContent | typeof unitHomeContent;
  resolvedParts: Record<number, unknown>;
}

const page = publicPage({
  component: 'Public/HomePage',
  pageProps: { tenantSwitchTarget: 'same-page' },
});

/** Public homepage composed through `RichContentParser` inside the real `PublicLayout`. */
const meta = preview.type<{ args: HomeArgs }>().meta({
  ...page,
  title: 'Public/Pages/Home',
  component: HomePage as Component,
  globals: { surface: 'public' },
  args: {
    heading: 'Vilniaus universiteto Studentų atstovybė',
    content: homeContent,
    resolvedParts: homeResolvedParts,
  },
  parameters: {
    ...page.parameters,
    controls: { disable: true, include: [] },
  },
});

export default meta;

export const Central = meta.story();

export const UnitSite = meta.story({
  args: {
    heading: 'Vilniaus universiteto Studentų atstovybė Matematikos ir informatikos fakultete',
    content: unitHomeContent,
    resolvedParts: unitHomeResolvedParts,
  },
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
