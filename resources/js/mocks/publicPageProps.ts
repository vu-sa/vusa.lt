import type { NavItem, NavLink } from '@/Components/Public/Nav/types';

import { defaultPageProps } from './defaultPageProps';
import { publicTypesenseConfig } from './publicSearch';
import { otherStoryLocale, storyLocale } from './storyLocale';

/** `NavItem.links` is an array of columns, each an array of links — not a flat list. */
export const navItem = (name: string, columns: NavLink[][]): NavItem => ({
  id: name,
  name,
  cols: columns.length,
  links: columns,
});

export const navLink = (
  name: string,
  url: string,
  description: string,
  extra: Partial<NavLink> = {},
): NavLink => ({
  name,
  description,
  url,
  type: 'link',
  ...extra,
});

const quickLinks = [
  { id: 1, text: 'Ad Astra 2026', link: '#', icon: null, is_important: false },
  { id: 2, text: 'Tapk VU SA nariu (-e)!', link: '#', icon: null, is_important: true },
  { id: 3, text: 'Renginių kalendorius', link: '#', icon: null, is_important: false },
];

/** The site a visitor is on: the central one, or a unit's own subdomain. */
export const publicTenants = {
  central: {
    id: 1,
    alias: 'vusa',
    shortname: 'VU SA',
    type: 'pagrindinis',
    subdomain: 'www',
    homeUrl: '/lt',
    links: quickLinks,
    banners: [],
  },
  unit: {
    id: 3,
    alias: 'mif',
    shortname: 'VU SA MIF',
    type: 'padalinys',
    subdomain: 'mif',
    homeUrl: '/lt',
    links: quickLinks.slice(0, 2),
    banners: [],
  },
};

/** What every public page receives, for a guest. */
export function publicPageProps(tenant: keyof typeof publicTenants = 'central') {
  const defaults = defaultPageProps();

  return {
    ...defaults,
    app: {
      ...defaults.app,
      path: storyLocale.value,
      subdomain: publicTenants[tenant].subdomain,
      name: 'VU SA',
    },
    auth: null,
    adminNavigation: null,
    typesenseConfig: publicTypesenseConfig,
    otherLangURL: `/${otherStoryLocale()}`,
    tenantSwitchTarget: 'home',
    publicEditLink: null,
    tenant: { ...publicTenants[tenant], homeUrl: `/${storyLocale.value}` },
    mainNavigation: [
      navItem('VU SA', [
        [
          navLink('Kas yra VU SA?', '/lt/apie-mus', 'Daugiau nei 30 metų atstovaujame studentams'),
          navLink('Struktūra', '/lt/struktura', 'Kaip veikia organizacija'),
        ],
        [
          navLink('Ad Astra', '/lt/ad-astra', 'Integracijos festivalis', {
            type: 'card',
            image: '/images/placeholders/foto1.jpg',
          }),
          navLink('Pirmakursių stovyklos', '/lt/stovyklos', 'Bendruomenės pradžia'),
        ],
      ]),
      navItem('Studijos ir mokslas', [
        [
          navLink(
            'Akademinė informacija',
            '/lt/akademine-informacija',
            'Ką verta žinoti apie studijas',
          ),
        ],
        [navLink('Finansinė parama', '/lt/finansine-parama', 'Stipendijos ir parama')],
      ]),
      navItem('Iniciatyvos', [
        [navLink('START FM', 'https://startfm.lt', 'Studentų radijas 94.2')],
        [navLink('Savanorystė', '/lt/savanoryste', 'Prisidėk prie pokyčių')],
      ]),
      navItem('Kontaktai', [[navLink('Centrinis biuras', '/lt/kontaktai', 'Universiteto g. 3')]]),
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
        links: [{ id: 31, name: 'START FM', url: 'https://startfm.lt', new_tab: true }],
      },
    ],
  };
}
