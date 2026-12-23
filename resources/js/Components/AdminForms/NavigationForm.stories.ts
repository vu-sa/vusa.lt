import preview from '#storybook/preview';
import { topics } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import NavigationForm from './NavigationForm.vue';

/** Link, heading or card inside a public menu. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/Content/Navigation item',
  component: NavigationForm,
  globals: { surface: 'admin' },
  args: {
    navigation: { id: 11, name: 'Stipendijos', url: '/lt/stipendijos', parent_id: 1, lang: 'lt', is_active: true, order: 1, extra_attributes: { column: 1, type: 'link' } } as never,
    parentElements: [{ id: 1, name: 'Studentams', parent_id: 0, lang: 'lt' }, { id: 2, name: 'Apie mus', parent_id: 0, lang: 'lt' }] as never,
    topicOptions: topics,
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    navigation: { name: '', url: '', parent_id: 1, lang: 'lt', is_active: true, extra_attributes: {} } as never,
    rememberKey: 'CreateNavigation',
    enableDelete: false,
  },
});

export const Edit = meta.story();
