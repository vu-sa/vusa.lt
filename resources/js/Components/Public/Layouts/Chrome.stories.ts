import preview from '#storybook/preview';
import SiteFooter from '@/Components/Public/FullWidth/SiteFooter.vue';
import MainNavigationMenuContent from '@/Components/Public/Nav/MainNavigationMenuContent.vue';
import SecondMenu from '@/Components/Public/Nav/SecondMenu.vue';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import { createBreadcrumbState } from '@/Composables/useBreadcrumbsUnified';
import { navItem, navLink, publicPageProps } from '@/mocks/publicPageProps';
import { withPageProps } from '@/mocks/withPageProps';

import MainNavigation from './MainNavigation.vue';

/**
 * Shared public site chrome: header, secondary quick-links bar, mega menu panel, breadcrumbs, and
 * footer. Review in both themes with the toolbar.
 */
const meta = preview.meta({
  title: 'Public/Chrome/Header and footer',
  component: MainNavigation,
  subcomponents: { SecondMenu, MainNavigationMenuContent, PublicBreadcrumbs, SiteFooter },
  globals: { surface: 'public' },
  decorators: [withPageProps(publicPageProps())],
});

export default meta;

/** Fixed header in production; wrapped with reserved height so it never overlaps adjacent docs blocks. */
export const Header = meta.story({
  parameters: { docs: { story: { inline: false, height: '360px' } } },
  render: () => ({
    components: { MainNavigation },
    template: '<div class="relative min-h-64"><MainNavigation :is-theme-dark="false" /></div>',
  }),
});

/** Tenant quick-links row (sentence case; primary nav stays uppercase). */
export const SecondaryBar = meta.story({
  render: () => ({
    components: { SecondMenu },
    template: '<SecondMenu />',
  }),
});

/** Mega-menu panel; the featured card stays fixed-dark in both themes by design. */
export const MegaMenuPanel = meta.story({
  render: () => ({
    components: { MainNavigationMenuContent },
    setup() {
      const item = navItem('VU SA', [
        [
          { name: 'Renginiai', type: 'heading' },
          navLink('Ad Astra', '/lt/ad-astra', 'Integracijos festivalis', { type: 'card', image: '/images/placeholders/foto1.jpg' }),
          navLink('Pirmakursių stovyklos', '/lt/stovyklos', 'Bendruomenės pradžia'),
        ],
        [
          { name: 'Projektai', type: 'heading' },
          navLink('START FM', 'https://startfm.lt', 'Studentų radijas 94.2'),
          navLink('Savanorystė', '/lt/savanoryste', 'Prisidėk prie pokyčių'),
        ],
      ]);

      return { item };
    },
    template: '<div class="max-w-4xl border border-border"><MainNavigationMenuContent :item="item" is-used-without-root /></div>',
  }),
});

/** Hairline breadcrumb trail rendered by `PublicLayout` above every page. */
export const Breadcrumbs = meta.story({
  render: () => ({
    components: { PublicBreadcrumbs },
    setup() {
      const state = createBreadcrumbState('public');
      state.set([
        { label: 'Pradinis', href: '/' },
        { label: 'Naujienos', href: '/lt/naujienos' },
        { label: 'Atstovavimas' },
      ]);

      return {};
    },
    template: '<div class="p-4"><PublicBreadcrumbs /></div>',
  }),
});

export const Footer = meta.story({
  render: () => ({
    components: { SiteFooter },
    template: '<SiteFooter />',
  }),
});
