import { expect, screen } from 'storybook/test';

import preview from '#storybook/preview';
import { bannerHistory } from '@/mocks/activityFixtures';
import { formImage, tenants, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import BannerForm from './BannerForm.vue';

/** Banner shown on public pages. */
const meta = preview.meta({
  ...pageForm({ apiRoutes: bannerHistory }),
  title: 'Admin/Content/Banner form',
  component: BannerForm,
  globals: { surface: 'admin' },
  args: {
    banner: {
      id: 1,
      title: 'Tapk VU SA nariu',
      link_url: 'https://www.vusa.lt/tapk-nariu',
      is_active: 1,
      tenant_id: tenants[0]?.id,
      image_media: formImage,
      ...timestamps,
    },
    assignableTenants: tenants,
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    banner: { title: '', link_url: '', is_active: 1, image_media: null },
    rememberKey: 'CreateBanner',
    enableDelete: false,
  },
});

/** With a single unit there is nothing to choose, so the field is not shown. */
export const OneUnit = meta.story({ args: { assignableTenants: tenants.slice(0, 1) } });

export const Edit = meta.story();

export const EditHistory = Edit.extend({
  play: async ({ canvas, userEvent }) => {
    await userEvent.click(await canvas.findByRole('button', { name: 'Pakeitimų istorija' }));
    await expect(await screen.findByText('https://www.vusa.lt/nariai')).toBeInTheDocument();
  },
});

/** Guards the Language toolbar on admin forms. */
export const EditInEnglish = Edit.extend({
  tags: ['variant'],
  globals: { locale: 'en' },
  play: async ({ canvas }) => {
    await expect(await canvas.findByRole('button', { name: 'Save' })).toBeVisible();
    await expect(canvas.getByText('Publishing')).toBeVisible();
  },
});
