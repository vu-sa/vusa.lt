import type { Component } from 'vue';

import preview from '#storybook/preview';
import type {
  AdminFooterColumn,
  AdminNavigationLink,
  AdminNavigationRoot,
  TranslationSummary,
} from '@/Features/Admin/NavigationBuilder/types';
import { adminPage } from '@/mocks/adminPageStory';
import { linkRoutes } from '@/mocks/apiFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import IndexNavigation from './IndexNavigation.vue';

type State = 'populated' | 'empty' | 'trash';

function navLink(
  id: number,
  name: string,
  overrides: Partial<AdminNavigationLink> = {},
): AdminNavigationLink {
  return {
    id,
    name,
    url: `/lt/${name.toLowerCase().replace(/\s+/g, '-')}`,
    parent_id: 1,
    lang: 'lt',
    order: id,
    is_active: true,
    extra_attributes: {},
    ...overrides,
  };
}

const headerRoots: AdminNavigationRoot[] = [
  {
    ...navLink(1, 'Studentams'),
    parent_id: 0,
    extra_attributes: { cols: 3 },
    cols: 3,
    links: [
      [
        navLink(11, 'Studijų kokybė', {
          extra_attributes: { column: 1, description: 'Kaip pranešti apie problemą' },
        }),
        navLink(12, 'Socialinės stipendijos', { extra_attributes: { column: 1 } }),
      ],
      [
        navLink(13, 'Akademinė informacija', {
          extra_attributes: { column: 2, small_text: 'Nauja', badge_variant: 'rose' },
        }),
        navLink(14, 'Tarptautinės studijos', { extra_attributes: { column: 2, featured: true } }),
      ],
      [],
    ],
  },
  {
    ...navLink(2, 'Apie VU SA'),
    parent_id: 0,
    extra_attributes: { cols: 3 },
    cols: 3,
    links: [
      [
        navLink(21, 'Struktūra', {
          parent_id: 2,
          extra_attributes: { type: 'heading', column: 1 },
        }),
        navLink(22, 'Padaliniai', { parent_id: 2, extra_attributes: { column: 1 } }),
        navLink(23, 'Kontaktai', { parent_id: 2, extra_attributes: { column: 1 } }),
      ],
      [],
      [],
    ],
  },
];

const footerColumns: AdminFooterColumn[] = [
  {
    ...navLink(100, 'Studentams', {
      parent_id: 0,
      url: '',
      extra_attributes: { location: 'footer' },
    }),
    links: [
      navLink(101, 'Stipendijos', {
        parent_id: 100,
        url: '/lt/stipendijos',
        extra_attributes: { location: 'footer' },
      }),
      navLink(102, 'Bendrabučiai', {
        parent_id: 100,
        url: '/lt/bendrabuciai',
        extra_attributes: { location: 'footer' },
      }),
    ],
  },
  {
    ...navLink(200, 'Organizacija', {
      parent_id: 0,
      url: '',
      extra_attributes: { location: 'footer' },
    }),
    links: [
      navLink(201, 'Dokumentai', {
        parent_id: 200,
        url: '/lt/dokumentai',
        extra_attributes: { location: 'footer' },
      }),
      navLink(202, 'Kontaktai', {
        parent_id: 200,
        url: '/lt/kontaktai',
        extra_attributes: { location: 'footer' },
      }),
    ],
  },
];

const trashedItems = [
  {
    id: 301,
    name: 'Senoji pagalbos skiltis',
    url: '/lt/pagalba-2024',
    parent_id: 1,
    order: 4,
    deleted_at: '2026-11-12T09:00:00Z',
  },
  {
    id: 302,
    name: 'Archyviniai dokumentai',
    url: '/lt/archyvas',
    parent_id: 2,
    order: 5,
    deleted_at: '2026-11-10T14:30:00Z',
  },
];

const translationSummary: TranslationSummary = {
  counts: { lt: 11, en: 9 },
  mismatchedRoots: [{ order: 1, lt_children: 4, en_children: 2 }],
};

/**
 * Website editors use this page to arrange the public header mega-menu, manage footer columns and restore deleted links.
 * Open the Navigation builder story to test header menu editing on its own.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({
    routeName: 'navigation.index',
    apiRoutes: {
      ...linkRoutes,
      '/mock/api.v1.admin.trash.abilities': {
        data: Object.fromEntries(
          trashedItems.map((item) => [item.id, { restore: true, forceDelete: true }]),
        ),
      },
    },
  }),
  title: 'Admin/Navigation/Navigation page',
  component: IndexNavigation as Component,
  globals: { surface: 'admin' },
  argTypes: { state: { control: 'inline-radio', options: ['populated', 'empty', 'trash'] } },
  args: { state: 'populated' },
  render: renderPage<{ state: State }>(IndexNavigation, {
    props: ({ state }) => ({
      navigation: state === 'trash' ? trashedItems : state === 'empty' ? [] : headerRoots,
      footerNavigation: state === 'populated' ? footerColumns : [],
      lang: 'lt',
      showDeleted: state === 'trash',
      deletedCount: state === 'empty' ? 0 : trashedItems.length,
      translationSummary:
        state === 'populated'
          ? translationSummary
          : { counts: { lt: 0, en: 0 }, mismatchedRoots: [] },
      linkedRoot: null,
    }),
  }),
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Phone = meta.story({ ...phoneStory });
