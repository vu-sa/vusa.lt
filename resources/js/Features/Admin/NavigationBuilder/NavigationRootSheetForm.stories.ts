import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import NavigationRootSheetForm from './NavigationRootSheetForm.vue';

/** Top-level entry of the public menu. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(NavigationRootSheetForm, 'Atidaryti formą'),
  title: 'Admin/Forms/Content/Navigation menu',
  component: NavigationRootSheetForm,
  globals: { surface: 'admin' },
  args: {
    open: false,
    lang: 'lt',
    root: null,
  },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: {
    root: { id: 1, name: 'Studentams', url: '#', lang: 'lt', is_active: true, extra_attributes: {} },
  },
});
