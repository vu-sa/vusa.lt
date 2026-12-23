import preview from '#storybook/preview';
import { content, tenants } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import EditHomePage from './EditHomePage.vue';

/** Content blocks of a unit’s home page. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/Content/Home page',
  component: EditHomePage,
  globals: { surface: 'admin' },
  argTypes: {
    locale: { control: false },
    content: { control: false },
  },
  args: {
    tenant: tenants[2] as never,
    content: content as never,
    locale: 'lt',
  },
});

export default meta;

export const Default = meta.story();
