import preview from '#storybook/preview';
import { pageForm } from '@/mocks/formStory';

import EditSiteSettings from './EditSiteSettings.vue';

/** Public pages the site links to. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Settings/Site',
  component: EditSiteSettings,
  globals: { surface: 'admin' },
  argTypes: {
    selectedPages: { control: false },
  },
  args: {
    canEdit: true,
    selectedPages: {
      lt: { id: '1', title: 'Privatumo politika', lang: 'lt', tenant_shortname: 'VU SA' },
      en: null,
    },
  },
});

export default meta;

export const Default = meta.story();

export const ReadOnly = meta.story({ args: { canEdit: false } });
