import preview from '#storybook/preview';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import { Button } from '@/Components/ui/button';
import { createBreadcrumbState } from '@/Composables/useBreadcrumbsUnified';
import { phoneStory } from '@/mocks/phoneStory';
import { publicStage } from '@/mocks/publicPageStory';

import PageTitleBand from './PageTitleBand.vue';

/** Opening title band for public listing and detail pages: breadcrumbs, eyebrow, ruled `h1`, lead and right-side actions. */
const meta = preview.meta({
  title: 'Public/Base/Page title band',
  component: PageTitleBand,
  globals: { surface: 'public' },
  decorators: [publicStage()],
  argTypes: {
    eyebrow: { control: 'text' },
    title: { control: 'text' },
    lead: { control: 'text' },
    size: { control: 'inline-radio', options: ['sm', 'md', 'lg', 'xl'] },
    spacing: { control: 'inline-radio', options: ['none', 'tight', 'default', 'loose'] },
  },
  args: {
    eyebrow: 'Atstovavimas',
    title: 'Studentų atstovai fakultetuose',
    lead: 'Rask savo fakulteto studentų atstovus, posėdžių darbotvarkes ir būdus prisidėti prie sprendimų.',
    size: 'lg',
    spacing: 'default',
  },
  parameters: {
    layout: 'fullscreen',
    controls: { include: ['eyebrow', 'title', 'lead', 'size', 'spacing'] },
  },
});

export default meta;

export const Default = meta.story();

export const WithActionsAndBreadcrumbs = meta.story({
  render: args => ({
    components: { Button, PageTitleBand, PublicBreadcrumbs },
    setup() {
      const breadcrumbs = createBreadcrumbState('public');
      breadcrumbs.set([
        { label: 'Pradinis', href: '/lt' },
        { label: 'Kontaktai', href: '/lt/kontaktai' },
        { label: 'Studentų atstovai' },
      ]);

      return { args };
    },
    template: `
      <PageTitleBand v-bind="args">
        <template #breadcrumbs>
          <PublicBreadcrumbs variant="inline" />
        </template>
        <template #actions>
          <Button variant="brand">Kandidatuoti</Button>
        </template>
      </PageTitleBand>
    `,
  }),
});

export const LongTitle = WithActionsAndBreadcrumbs.extend({
  args: {
    eyebrow: 'Studijų procesas',
    title: 'Vilniaus universiteto studentų akademinių teisių, apeliacijų ir studijų programų vertinimo tvarka',
    lead: 'Kaip kreiptis dėl egzamino įvertinimo peržiūros, kur rasti galiojančius dokumentus ir kas gali padėti tavo fakultete.',
  },
});

export const Phone = WithActionsAndBreadcrumbs.extend({
  ...phoneStory,
});
