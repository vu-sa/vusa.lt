import preview from '#storybook/preview';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { withPageProps } from '@/mocks/withPageProps';

import LoginForm from './LoginForm.vue';

/** Mano VU SA sign-in screen (Microsoft SSO + local credentials, status banner, validation errors). */
const meta = preview.meta({
  title: 'Admin/Home and account/Login',
  component: LoginForm,
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
  decorators: [withPageProps(defaultPageProps() as never)],
});

export default meta;

export const Default = meta.story();

export const WithErrors = meta.story({
  decorators: [
    withPageProps({
      ...defaultPageProps(),
      errors: { email: 'Šie prisijungimo duomenys neatitinka mūsų įrašų.' },
    }),
  ],
  // The shared page mock would show this error on every form of the Docs page.
  parameters: { docs: { story: { inline: false, height: '720px' } } },
});

export const WithStatus = meta.story({
  tags: ['variant'],
  args: { status: 'Prisijungimo sesija atnaujinta.' },
});
