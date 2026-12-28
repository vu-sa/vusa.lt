import preview from '#storybook/preview';
import { quickLinkHistory } from '@/mocks/activityFixtures';
import { linkRoutes } from '@/mocks/apiFixtures';
import { tenants, timestamps, topics } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import { iconRoutes } from '@/mocks/iconFixtures';

import QuickLinkForm from './QuickLinkForm.vue';

/** Shortcut button on a unit’s home page. */
const meta = preview.meta({
  ...pageForm({ apiRoutes: { ...linkRoutes, ...iconRoutes, ...quickLinkHistory } }),
  title: 'Admin/Content/Quick link form',
  component: QuickLinkForm,
  globals: { surface: 'admin' },
  args: {
    quickLink: {
      id: 1,
      text: 'Stipendijos',
      link: '/lt/stipendijos',
      lang: 'lt',
      icon: 'money-24-regular',
      is_important: true,
      is_active: true,
      tenant_id: 1,
      ...timestamps,
    } as never,
    tenantOptions: tenants,
    topicOptions: topics,
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    quickLink: {
      text: '',
      link: '',
      lang: 'lt',
      icon: '',
      is_important: false,
      is_active: true,
      tenant_id: null,
    } as never,
    rememberKey: 'CreateQuickLink',
    enableDelete: false,
  },
});

export const Edit = meta.story();

export const Inactive = meta.story({
  tags: ['variant'],
  args: {
    quickLink: {
      id: 1,
      text: 'Registracija į stovyklą',
      link: '/lt/stovykla',
      lang: 'lt',
      icon: 'money-24-regular',
      is_important: false,
      is_active: false,
      tenant_id: 1,
      ...timestamps,
    } as never,
  },
});
