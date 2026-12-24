import { expect, userEvent, within } from 'storybook/test';
import { computed, defineComponent, h, onBeforeUnmount, type Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { trackPageAddress } from '@/mocks/pageAddress';
import { phoneStory } from '@/mocks/phoneStory';
import { studySetsByTenant, studySetTenants } from '@/mocks/publicContentFixtures';
import { publicPage } from '@/mocks/publicPageStory';

import ShowStudySets from './ShowStudySets.vue';

type State = 'faculty' | 'none';

const MIF_TENANT_ID = '3';

const pageConfig = publicPage({
  component: 'Public/ShowStudySets',
  pageProps: { tenantSwitchTarget: 'same-page' },
});

/** Individual study sets grouped by faculty with client-side search, semester filter and course reviews. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...pageConfig,
  title: 'Public/Pages/Study sets',
  component: ShowStudySets as Component,
  globals: { surface: 'public' },
  argTypes: {
    state: { control: 'inline-radio', options: ['faculty', 'none'] },
  },
  args: { state: 'faculty' },
  parameters: {
    ...pageConfig.parameters,
    controls: { include: ['state'] },
  },
  render: args => ({
    setup() {
      const key = computed(() => args.state);
      const clearAddress = trackPageAddress();
      onBeforeUnmount(clearAddress);

      const Page = defineComponent({
        setup() {
          const url = new URL(window.location.href);
          url.searchParams.set('faculty', MIF_TENANT_ID);
          window.history.replaceState(window.history.state, '', url.toString());

          return () => h(ShowStudySets, {
            tenants: studySetTenants,
            studySetsByTenant: args.state === 'none' ? {} : studySetsByTenant,
          });
        },
      });

      return () => h(Page, { key: key.value });
    },
  }),
});

export default meta;

export const OneFaculty = meta.story();

export const AllFaculties = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('checkbox', { name: 'Visi padaliniai' }));
    await expect(await canvas.findByText('Skaitmeninė humanitarika ir tekstynai')).toBeVisible();
  },
});

export const None = meta.story({
  args: { state: 'none' },
});

export const NoMatch = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.type(await canvas.findByRole('textbox', { name: 'Ieškoti dalykų ar komplektų...' }), 'neegzistuojantis');
    await expect(await canvas.findByText('Nerasta atitinkančių studijų komplektų.')).toBeVisible();
  },
});

export const Phone = meta.story({ ...phoneStory });
