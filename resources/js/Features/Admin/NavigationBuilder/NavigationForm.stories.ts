import { expect, screen, userEvent, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import { navigationHistory } from '@/mocks/activityFixtures';
import { linkRoutes } from '@/mocks/apiFixtures';
import { topics } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import { iconRoutes } from '@/mocks/iconFixtures';
import { inDocsFrame } from '@/mocks/overlayStory';

import NavigationForm from './NavigationForm.vue';
import type { AdminNavigationExtraAttributes, AdminNavigationLink } from './types';

const image = `data:image/svg+xml;utf8,${encodeURIComponent(
  '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#b91c1c"/><stop offset="1" stop-color="#1e3a5f"/></linearGradient></defs><rect width="800" height="600" fill="url(#g)"/></svg>',
)}`;

const item = (
  id: number,
  name: string,
  parent_id: number,
  extra_attributes: AdminNavigationExtraAttributes = {},
  url = '/lt/stipendijos',
): AdminNavigationLink => ({
  id,
  name,
  url,
  parent_id,
  extra_attributes,
  lang: 'lt',
  order: id,
  is_active: true,
});

const roots = [item(1, 'Studentams', 0), item(2, 'Apie mus', 0)];
const footerRoots = [item(3, 'Informacija', 0, { location: 'footer', type: 'heading' }, '#')];

const menuItems = [
  ...roots,
  item(10, 'Finansinė parama', 1, { type: 'heading' }),
  item(12, 'Paskolos', 1),
  item(13, 'Įmokos už studijas', 1),
  item(14, 'Studijų kokybė', 1, { column: 2 }),
  item(20, 'Struktūra', 2),
];

/** Link, heading or card inside a public menu. */
const meta = preview.meta({
  ...pageForm({ apiRoutes: { ...linkRoutes, ...iconRoutes, ...navigationHistory } }),
  title: 'Admin/Navigation/Navigation item form',
  component: NavigationForm,
  globals: { surface: 'admin' },
  args: {
    navigation: item(11, 'Stipendijos', 1, {
      type: 'link',
      column: 1,
      icon: 'money-24-regular',
    }) as never,
    parentElements: roots as never,
    menuItems,
    topicOptions: topics,
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    navigation: {
      name: '',
      url: '',
      parent_id: 1,
      lang: 'lt',
      is_active: true,
      extra_attributes: {},
    } as never,
    rememberKey: 'CreateNavigation',
    enableDelete: false,
  },
});

export const Edit = meta.story();

export const ImageCard = meta.story({
  args: {
    navigation: item(11, 'Tapk savanoriu', 1, {
      type: 'card',
      column: 3,
      image,
      eyebrow: 'Prisijunk',
      cta: 'Registruokis',
      description: 'Padėk organizuoti renginius.',
      small_text: 'Nauja',
      badge_variant: 'amber',
    }) as never,
  },
});

export const Heading = meta.story({
  args: { navigation: item(11, 'Parama', 1, { type: 'heading' }, '#') as never },
});

export const Divider = meta.story({
  args: { navigation: item(11, '', 1, { type: 'divider' }, '#') as never },
});

export const ExternalLink = meta.story({
  args: {
    navigation: item(
      11,
      'Studijas reglamentuojantys dokumentai',
      1,
      { new_tab: true },
      'https://www.vu.lt/studijos',
    ) as never,
  },
});

export const UnpublishedTarget = meta.story({
  args: { navigation: item(11, 'Nauja tvarka', 1, {}, '/lt/juodrastis') as never },
});

export const FooterLink = meta.story({
  args: {
    navigation: item(
      31,
      'Privatumas',
      3,
      { location: 'footer', type: 'link' },
      'https://www.vusa.lt/lt/privatumas',
    ) as never,
    parentElements: footerRoots as never,
    menuItems: [
      ...footerRoots,
      item(30, 'Kontaktai', 3, { location: 'footer' }),
      item(32, 'Dokumentai', 3, { location: 'footer' }),
    ],
  },
});

/** Search stays inside the picker, and the chosen icon replaces the old one. */
export const PickingAnIcon = meta.story({
  play: async ({ canvas }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(canvas.getByTestId('icon-picker-trigger'));
    await userEvent.type(await screen.findByPlaceholderText('Ieškoti ikonos'), 'kalendorius');
    await userEvent.click(await screen.findByRole('button', { name: 'Calendar' }));
    await waitFor(() =>
      expect(canvas.getByTestId('icon-picker-trigger')).toHaveTextContent('Calendar'),
    );
  },
});
