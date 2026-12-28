import { expect, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage, representativeWorkspaces } from '@/mocks/adminPageStory';
import { usePage } from '@/mocks/inertia.storybook';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import ShowAppearance from './ShowAppearance.vue';

const { auth } = usePage().props as unknown as { auth: { user: Record<string, unknown> } };
const withPreferences = (ui_preferences: Record<string, unknown>, season: unknown = null) => ({
  parameters: {
    pageProps: {
      adminNavigation: { workspaces: representativeWorkspaces },
      season,
      auth: { ...auth, user: { ...auth.user, ui_preferences } },
    },
  },
});

const photo = (key: string, url: string, label: string | null) => ({
  key,
  url,
  thumb: url,
  srcset: null,
  focalPoint: '50% 50%',
  label,
});
const weather = {
  city: 'vilnius',
  snow: 0,
  rain: 2,
  condition: 'rain',
  cloudCover: 70,
  wind: 4,
  isDay: true,
  temperature: 3,
};

/** Išvaizda: every choice applies at once to the page around it. */
const meta = preview.meta({
  ...adminPage({
    routeName: 'profile.appearance',
    apiRoutes: { 'weather.show': { data: weather }, 'admin/weather': { data: weather } },
  }),
  title: 'Admin/Home and account/Appearance',
  component: ShowAppearance as Component,
  // Draws the chosen background itself.
  globals: { surface: 'admin', background: 'plain' },
  args: {
    ownPhoto: photo('auto', '/images/placeholders/foto1.jpg', null),
    communityPhotos: [
      photo('community:turtle', '/images/become-a-member/20250510_VUSA-144.webp', 'Vėžlys'),
      photo('community:members', '/images/become-a-member/20250510_VUSA-156.webp', 'VU SA nariai'),
      photo('community:jump', '/images/become-a-member/20250510_VUSA-88.webp', 'Šuolis'),
      photo('community:training', '/images/become-a-member/mokymai2025-5.webp', 'Mokymai'),
      photo('community:courtyard', '/images/become-a-member/VU%20SA%2024-25-06.webp', 'Kiemelis'),
      photo('community:camp', '/images/photos/stovykla.jpg', 'Stovykla'),
      photo('community:university', '/images/photos/vu.jpg', 'Universitetas'),
    ],
    tenantPhotos: [
      photo('tenant:1', '/images/placeholders/foto2.jpg', 'VU SA EVAF'),
      photo('tenant:2', '/images/placeholders/foto3.jpg', 'VU SA IF'),
      photo('tenant:3', '/images/placeholders/foto4.jpg', 'VU SA MIF'),
    ],
  },
});

export default meta;

/** Someone who has chosen nothing, outside the winter season: plain paper, so no snow or rain to set. */
export const NothingChosen = meta.story({
  ...withPreferences({}),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const canvas = within(canvasElement);
    await expect(canvasElement.querySelector('[data-section="precipitation"]')).toBeNull();
    await userEvent.click(await canvas.findByRole('radio', { name: 'Žiema' }));
    await waitFor(() =>
      expect(canvasElement.querySelector('[data-slot="app-background"]')).not.toBeNull(),
    );
    await expect(canvas.getByRole('group', { name: 'Sniegas ir lietus' })).toBeVisible();
  },
});

export const WinterInTheRain = meta.story(
  withPreferences({ background: 'winter', hero_photo: 'community:camp' }),
);

export const AlwaysSnowing = meta.story(
  withPreferences({ background: 'winter', precipitation: 'snow' }),
);

export const AutomaticInSeason = meta.story(
  withPreferences({}, { key: 'advent', year: 2026, treeLocked: false }),
);

export const Phone = meta.story({
  ...withPreferences({ background: 'winter' }),
  globals: phoneStory.globals,
});
