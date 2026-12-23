import preview from '#storybook/preview';
import { content, tags, tenants, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import PageForm from './PageForm.vue';

/** Public page: content on the left, structure and publishing in the aside. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/Content/Page',
  component: PageForm,
  globals: { surface: 'admin' },
  args: {
    page: {
      id: 1,
      title: 'Socialinės stipendijos',
      permalink: 'socialines-stipendijos',
      content,
      lang: 'lt',
      tenant_id: 1,
      tenant: tenants[0],
      is_active: true,
      layout: 'default',
      show_table_of_contents: true,
      show_title: true,
      show_breadcrumbs: true,
      highlights: [],
      meta_description: 'Kam skiriamos socialinės stipendijos ir kaip pateikti prašymą.',
      featured_image: '',
      descendant_ids: [],
      ...timestamps,
    } as never,
    availableTags: tags as never,
    submitUrl: '/mano/pages/1',
    submitMethod: 'patch',
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    page: { title: '', permalink: '', content: { parts: [] }, lang: 'lt', tenant_id: null, is_active: true, highlights: [] } as never,
    assignableTenants: tenants as never,
    rememberKey: 'CreatePage',
    submitUrl: '/mano/pages',
    submitMethod: 'post',
    enableDelete: false,
  },
});

export const Edit = meta.story();
