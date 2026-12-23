import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { TooltipProvider } from '@/Components/ui/tooltip';

import NavigationBuilder from './NavigationBuilder.vue';
import type { AdminNavigationLink, AdminNavigationRoot } from './types';

/** Inline SVG so the story renders the full-height background card without network fetches. */
const heroImage = `data:image/svg+xml;utf8,${encodeURIComponent(
  '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#b91c1c"/><stop offset="1" stop-color="#7f1d1d"/></linearGradient></defs><rect width="800" height="600" fill="url(#g)"/></svg>',
)}`;

function link(id: number, name: string, overrides: Partial<AdminNavigationLink> = {}): AdminNavigationLink {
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

const studentamsRoot: AdminNavigationRoot = {
  ...link(1, 'Studentams'),
  parent_id: 0,
  extra_attributes: { cols: 3 },
  cols: 3,
  links: [
    [link(10, 'Tapk savanoriu', { extra_attributes: { type: 'full-height-background-link', image: heroImage, column: 1 } })],
    [
      link(20, 'Studijų kokybė', { extra_attributes: { column: 2, description: 'Kaip pranešti apie problemą' } }),
      link(21, 'Socialinės stipendijos', { extra_attributes: { column: 2 } }),
      link(22, 'Akademinė informacija', { extra_attributes: { column: 2, small_text: 'Nauja', badge_variant: 'rose' } }),
      link(23, 'Tarptautinės studijos', { extra_attributes: { column: 2, featured: true } }),
    ],
    [],
  ],
};

const apieRoot: AdminNavigationRoot = {
  ...link(2, 'Apie VU SA'),
  parent_id: 0,
  extra_attributes: { cols: 3 },
  cols: 3,
  links: [
    [
      link(30, 'Struktūra', { parent_id: 2, extra_attributes: { type: 'heading', column: 1 } }),
      link(31, 'Padaliniai', { parent_id: 2, extra_attributes: { column: 1 } }),
      link(32, 'Kontaktai', { parent_id: 2, extra_attributes: { column: 1 } }),
    ],
    [],
    [],
  ],
};

/** Interactive visual mega-menu navigation editor for public site roots and columns. */
const meta = preview.meta({
  title: 'Admin/Features/NavigationBuilder',
  component: NavigationBuilder,
  globals: { surface: 'admin' },
  decorators: [() => ({ components: { TooltipProvider }, template: '<TooltipProvider><story /></TooltipProvider>' })],
  argTypes: {
    roots: { control: false },
  },
  args: {
    roots: [studentamsRoot, apieRoot],
    lang: 'lt',
  },
});

export default meta;

export const EditMode = meta.story();

/** Phone width: columns, root header, and full-height card must stay inside the admin content area. */
export const EditModeMobile = meta.story({
  ...phoneStory,
});

export const WithInactiveRoot = meta.story({
  args: {
    roots: [{ ...studentamsRoot, is_active: false }],
  },
});
