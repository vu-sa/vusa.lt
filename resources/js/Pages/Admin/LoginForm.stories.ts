import preview from '#storybook/preview';
import { usePage } from '@/mocks/inertia.storybook';

import LoginForm from './LoginForm.vue';

interface LoginStoryArgs {
  status: string;
  emailError: string;
}

/** Mano VU SA sign-in screen (Microsoft SSO + local credentials, status banner, validation errors). */
const meta = preview.type<{ args: LoginStoryArgs }>().meta({
  title: 'Admin/Layouts/LoginForm',
  component: LoginForm,
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen', controls: { include: ['status', 'emailError'] } },
  argTypes: {
    status: { control: 'text', description: 'Session status banner message' },
    emailError: { control: 'text', description: 'Validation error injected via $page.props.errors.email' },
  },
  args: {
    status: '',
    emailError: '',
  },
  render: args => ({
    components: { LoginForm },
    setup() {
      usePage.mockImplementation(() => ({
        props: {
          app: { locale: 'lt', subdomain: 'www' },
          errors: args.emailError ? { email: args.emailError } : {},
          organization: { privacyPageUrl: '#' },
        },
      }));

      return { args };
    },
    template: '<LoginForm :status="args.status || undefined" />',
  }),
});

export default meta;

export const Default = meta.story();

export const WithErrors = meta.story({
  args: {
    emailError: 'Šie prisijungimo duomenys neatitinka mūsų įrašų.',
  },
});

export const WithStatus = meta.story({
  args: {
    status: 'Prisijungimo sesija atnaujinta.',
  },
});
