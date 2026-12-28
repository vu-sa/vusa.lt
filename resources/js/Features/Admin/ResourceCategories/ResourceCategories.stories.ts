import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { iconRoutes } from '@/mocks/iconFixtures';
import { overlayStory } from '@/mocks/overlayStory';

import ResourceCategorySheetForm from './ResourceCategorySheetForm.vue';

/** Slide-over sheet form for creating and editing reservation resource categories. */
const meta = preview.meta({
  ...sheetForm({ apiRoutes: iconRoutes }),
  ...overlayStory(ResourceCategorySheetForm, 'Atidaryti formą'),
  title: 'Admin/Resources/Resource category form',
  component: ResourceCategorySheetForm,
  globals: { surface: 'admin' },
  args: {
    open: false,
    category: null,
  },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: {
    category: {
      id: 4,
      name: { lt: 'Projektoriai', en: 'Projectors' },
      description: {
        lt: 'Projektoriai renginiams ir paskaitoms.',
        en: 'Projectors for events and lectures.',
      },
      icon: 'video-24-regular',
    },
  },
});
