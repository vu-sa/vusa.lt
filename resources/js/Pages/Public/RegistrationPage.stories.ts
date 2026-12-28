import { computed, defineComponent, h, onBeforeUnmount, type Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import {
  REGISTRATION_PREFILLED_INSTITUTION_ID,
  registrationFieldErrors,
  registrationForm,
  stubFormErrors,
} from '@/mocks/publicContentFixtures';
import { publicPage } from '@/mocks/publicPageStory';

import RegistrationPage from './RegistrationPage.vue';

type State = 'empty' | 'prefilled' | 'fieldErrors' | 'closed';

const pageConfig = publicPage({ component: 'Public/RegistrationPage' });

/** Public registration page with optional prefilled institution query param and validation errors. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...pageConfig,
  title: 'Public/Registrations/Page',
  component: RegistrationPage as Component,
  globals: { surface: 'public' },
  argTypes: {
    state: { control: 'inline-radio', options: ['empty', 'prefilled', 'fieldErrors', 'closed'] },
  },
  args: { state: 'empty' },
  parameters: {
    ...pageConfig.parameters,
    controls: { include: ['state'] },
  },
  render: (args) => ({
    setup() {
      const key = computed(() => args.state);
      const Page = defineComponent({
        setup() {
          const url = new URL(window.location.href);
          if (args.state === 'prefilled') {
            url.searchParams.set('institution', REGISTRATION_PREFILLED_INSTITUTION_ID);
          } else {
            url.searchParams.delete('institution');
          }
          window.history.replaceState(window.history.state, '', url.toString());

          const restoreErrors =
            args.state === 'fieldErrors' ? stubFormErrors(registrationFieldErrors) : undefined;
          onBeforeUnmount(() => {
            restoreErrors?.();
          });

          return () =>
            h(RegistrationPage, {
              form:
                args.state === 'closed'
                  ? { ...registrationForm, form_fields: [], is_closed: true, closed_message: null }
                  : registrationForm,
            });
        },
      });

      return () => h(Page, { key: key.value });
    },
  }),
});

export default meta;

export const Empty = meta.story();

export const Prefilled = meta.story({
  args: { state: 'prefilled' },
});

export const FieldErrors = meta.story({
  args: { state: 'fieldErrors' },
});

export const Closed = meta.story({
  args: { state: 'closed' },
});

export const Phone = meta.story({ ...phoneStory });
