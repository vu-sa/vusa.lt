import preview from '#storybook/preview';
import SiteFooter from '@/Components/Public/FullWidth/SiteFooter.vue';
import MainNavigationMenuContent from '@/Components/Public/Nav/MainNavigationMenuContent.vue';
import type { NavItem, NavLink } from '@/Components/Public/Nav/types';
import SecondMenu from '@/Components/Public/Nav/SecondMenu.vue';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import { createBreadcrumbState } from '@/Composables/useBreadcrumbsUnified';
import { withPageProps } from '@/mocks/withPageProps';

import MainNavigation from './MainNavigation.vue';

/** `NavItem.links` is an array of columns, each an array of links — not a flat list. */
const navItem = (name: string, columns: NavLink[][]): NavItem => ({ id: name, name, cols: columns.length, links: columns });

const link = (name: string, url: string, description: string, extra: Partial<NavLink> = {}): NavLink => ({
  name,
  description,
  url,
  type: 'link',
  ...extra,
});

const pageProps = {
  app: { locale: 'lt', subdomain: 'www', name: 'VU SA', url: 'http://www.vusa.test', path: 'lt' },
  tenants: [
    { id: 1, alias: 'vusa', shortname: 'VU SA', fullname: 'Vilniaus universiteto Studentų atstovybė', type: 'pagrindinis' },
    { id: 2, alias: 'mif', shortname: 'VU SA MIF', fullname: 'VU SA Matematikos ir informatikos fakultete', type: 'padalinys' },
    { id: 3, alias: 'if', shortname: 'VU SA IF', fullname: 'VU SA Istorijos fakultete', type: 'padalinys' },
  ],
  auth: { user: null, can: {} },
  flash: {},
  errors: {},
  otherLangURL: '/en',
  organization: {
    contacts: { it: 'it@vusa.lt', accounting: 'saskaitos@vusa.lt', phone: '+37052687144' },
    social: { facebook: '#', instagram: '#', linkedin: '#' },
    legal: {
      company_code: '193077294',
      vat_code: 'LT100015645710',
      address: { street: 'Universiteto g. 3, Observatorijos kiemelis', city: '01513, Vilnius, Lietuva' },
    },
  },
  tenant: {
    alias: 'vusa',
    shortname: 'VU SA',
    links: [
      { id: 1, text: 'Ad Astra 2026', link: '#' },
      { id: 2, text: 'Tapk VU SA nariu (-e)!', link: '#' },
      { id: 3, text: 'Renginių kalendorius', link: '#' },
    ],
  },
  mainNavigation: [
    navItem('VU SA', [
      [link('Kas yra VU SA?', '/lt/apie-mus', 'Daugiau nei 30 metų atstovaujame studentams'), link('Struktūra', '/lt/struktura', 'Kaip veikia organizacija')],
      [link('Ad Astra', '/lt/ad-astra', 'Integracijos festivalis', { type: 'card', image: '/images/placeholders/foto1.jpg' }), link('Pirmakursių stovyklos', '/lt/stovyklos', 'Bendruomenės pradžia')],
    ]),
    navItem('Studijos ir mokslas', [
      [link('Akademinė informacija', '/lt/akademine-informacija', 'Ką verta žinoti apie studijas')],
      [link('Finansinė parama', '/lt/finansine-parama', 'Stipendijos ir parama')],
    ]),
    navItem('Iniciatyvos', [
      [link('START FM', 'https://startfm.lt', 'Studentų radijas 94.2')],
      [link('Savanorystė', '/lt/savanoryste', 'Prisidėk prie pokyčių')],
    ]),
    navItem('Kontaktai', [[link('Centrinis biuras', '/lt/kontaktai', 'Universiteto g. 3')]]),
  ],
  footerNavigation: [
    {
      id: 1,
      name: 'Apie mus',
      url: '#',
      links: [
        { id: 11, name: 'Kas yra VU SA?', url: '#', new_tab: false },
        { id: 12, name: 'Struktūra', url: '#', new_tab: false },
      ],
    },
    {
      id: 2,
      name: 'Studentams',
      url: '',
      links: [
        { id: 21, name: 'Akademinė informacija', url: '#', new_tab: false },
        { id: 22, name: 'Finansinė parama', url: '#', new_tab: false },
      ],
    },
    {
      id: 3,
      name: 'Iniciatyvos',
      url: '#',
      links: [
        { id: 31, name: 'START FM', url: 'https://startfm.lt', new_tab: true },
      ],
    },
  ],
};

/**
 * Shared public site chrome: header, secondary quick-links bar, mega menu panel, breadcrumbs, and
 * footer. Review in both themes with the toolbar.
 */
const meta = preview.meta({
  title: 'Public/Chrome',
  component: MainNavigation,
  subcomponents: { SecondMenu, MainNavigationMenuContent, PublicBreadcrumbs, SiteFooter },
  globals: { surface: 'public' },
  decorators: [withPageProps(pageProps)],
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
          link('Ad Astra', '/lt/ad-astra', 'Integracijos festivalis', { type: 'card', image: '/images/placeholders/foto1.jpg' }),
          link('Pirmakursių stovyklos', '/lt/stovyklos', 'Bendruomenės pradžia'),
        ],
        [
          { name: 'Projektai', type: 'heading' },
          link('START FM', 'https://startfm.lt', 'Studentų radijas 94.2'),
          link('Savanorystė', '/lt/savanoryste', 'Prisidėk prie pokyčių'),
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
