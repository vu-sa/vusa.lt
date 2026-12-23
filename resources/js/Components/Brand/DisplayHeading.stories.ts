import preview from '#storybook/preview';
import SectionBand from '@/Components/Public/Base/SectionBand.vue';

import DisplayHeading from './DisplayHeading.vue';

/**
 * The signature headline block. Switch the toolbar's Theme to see the brand rule move between
 * VU SA red (light) and amber (dark), and Surface to see it adapt to admin vs public.
 */
const meta = preview.meta({
  title: 'Shared/Brand/DisplayHeading',
  component: DisplayHeading,
  parameters: { a11y: { test: 'error' } },
  argTypes: {
    size: { control: 'select', options: ['sm', 'md', 'lg', 'xl'] },
    as: { control: 'select', options: ['h1', 'h2', 'h3'] },
    rule: { control: 'boolean' },
  },
  args: {
    eyebrow: 'Naujienos',
    title: 'Kas naujo bendruomenėje',
    size: 'md',
    as: 'h2',
    rule: true,
  },
  decorators: [
    () => ({
      components: { SectionBand },
      template: '<SectionBand><story /></SectionBand>',
    }),
  ],
});

export default meta;

export const Default = meta.story();

export const WithLead = meta.story({
  args: {
    eyebrow: 'Renginių kalendorius',
    title: 'Renginiai',
    lead: 'Sek visus VU studentų renginius bei įvykius – nuo koncertų iki atstovavimo iniciatyvų.',
    size: 'lg',
    as: 'h1',
  },
});

/** Page-title scale, as used on a listing page's title band. */
export const PageTitle = meta.story({
  args: { title: 'Naujienų archyvas', eyebrow: 'Naujienos', size: 'xl', as: 'h1' },
});

/** No rule — for a heading already sitting inside a ruled block. */
export const WithoutRule = meta.story({
  args: { rule: false, eyebrow: undefined },
});

/** Long Lithuanian headlines are the real stress case: they must balance, not orphan a word. */
export const LongTitle = meta.story({
  args: {
    eyebrow: 'Atstovavimas',
    title: 'Pradedama kandidatų (-čių) į VU Senato studentų atstovus (-es) registracija',
    size: 'lg',
    as: 'h1',
  },
});

/** Every size at once — verifies that the scale actually steps cleanly at desktop width. */
export const Sizes = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { DisplayHeading },
    template: `
      <div class="flex flex-col gap-12">
        <DisplayHeading v-for="s in ['sm', 'md', 'lg', 'xl']" :key="s"
          :size="s" :eyebrow="s" title="Bendruomenės jausmas" />
      </div>
    `,
  }),
});
