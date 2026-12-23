import preview from '#storybook/preview';
import { pageForm } from '@/mocks/formStory';

import NavigationParentForm from './NavigationParentForm.vue';

/** Top-level entry of the public menu. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/Content/Navigation menu',
  component: NavigationParentForm,
  globals: { surface: 'admin' },
  args: {
    navigation: { id: 1, name: 'Studentams', url: '#', parent_id: 0, lang: 'lt', is_active: true, order: 1, extra_attributes: {} } as never,
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    navigation: { name: '', url: '#', parent_id: 0, lang: 'lt', is_active: true, extra_attributes: {} } as never,
    rememberKey: 'CreateNavigationParent',
    enableDelete: false,
  },
});

export const Edit = meta.story();
