import preview from '#storybook/preview';
import { timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import BannerForm from './BannerForm.vue';

/** Banner shown on public pages. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/Content/Banner',
  component: BannerForm,
  globals: { surface: 'admin' },
  args: {
    banner: { id: 1, title: 'Tapk VU SA nariu', link_url: 'https://www.vusa.lt/tapk-nariu', is_active: 1, image_url: '/images/icons/logos/vusa.lin.hor.svg', ...timestamps } as never,
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    banner: { title: '', link_url: '', is_active: 0, image_url: '' },
    rememberKey: 'CreateBanner',
    enableDelete: false,
  },
});

export const Edit = meta.story();
