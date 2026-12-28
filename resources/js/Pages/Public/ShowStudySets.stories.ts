import { expect, userEvent, within } from 'storybook/test';
import { computed, defineComponent, h, onBeforeUnmount, type Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { trackPageAddress } from '@/mocks/pageAddress';
import { phoneStory } from '@/mocks/phoneStory';
import { studySetsByTenant, studySetTenants } from '@/mocks/publicContentFixtures';
import { publicPage } from '@/mocks/publicPageStory';

import ShowStudySets from './ShowStudySets.vue';

type State = 'all' | 'faculty' | 'none';

const MIF_TENANT_ID = '3';

const pageConfig = publicPage({
  component: 'Public/ShowStudySets',
  pageProps: { tenantSwitchTarget: 'same-page' },
});

/** Individual study sets grouped by faculty; a set opens to its courses and their reviews. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...pageConfig,
  title: 'Public/Pages/Study sets',
  component: ShowStudySets as Component,
  globals: { surface: 'public' },
  argTypes: {
    state: { control: 'inline-radio', options: ['all', 'faculty', 'none'] },
  },
  args: { state: 'all' },
  parameters: {
    ...pageConfig.parameters,
    controls: { include: ['state'] },
  },
  render: (args) => ({
    setup() {
      const key = computed(() => args.state);
      const clearAddress = trackPageAddress();
      onBeforeUnmount(clearAddress);

      const Page = defineComponent({
        setup() {
          const url = new URL(window.location.href);
          if (args.state === 'faculty') url.searchParams.set('faculty', MIF_TENANT_ID);
          else url.searchParams.delete('faculty');
          window.history.replaceState(window.history.state, '', url.toString());

          return () =>
            h(ShowStudySets, {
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

export const AllFaculties = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const set = await canvas.findByRole('button', { name: /Duomenų analizės pagrindai/ });
    await userEvent.click(set);
    await userEvent.click(canvas.getAllByRole('button', { name: /Dėstytojų atsiliepimai/ })[0]!);
    await expect(await canvas.findByText('doc. dr. R. Kalinauskas')).toBeVisible();
  },
});

export const OneFaculty = meta.story({ args: { state: 'faculty' } });

export const None = meta.story({
  args: { state: 'none' },
});

export const NoMatch = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.type(
      await canvas.findByRole('searchbox', { name: 'Ieškoti dalykų ar komplektų...' }),
      'neegzistuojantis',
    );
    await expect(await canvas.findByText('Nerasta atitinkančių studijų komplektų.')).toBeVisible();
  },
});

export const Phone = meta.story({ ...phoneStory });
