import { ListTree, Send } from '@lucide/vue';
import { expect, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { Input } from '@/Components/ui/input';
import { inDocsFrame } from '@/mocks/overlayStory';

import FormCheckboxRow from './FormCheckboxRow.vue';
import FormPanel from './FormPanel.vue';
import FormToggleRow from './FormToggleRow.vue';

/** A titled group of settings, mostly in a form's side column. */
const meta = preview.meta({
  title: 'Admin UI/Page layouts/Form panel',
  component: FormPanel,
  subcomponents: { FormCheckboxRow, FormToggleRow },
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-sm p-6"><story /></div>' })],
});

export default meta;

/** Rarely changed settings: closed shows a compact summary in the header. */
export const Collapsible = meta.story({
  render: () => ({
    components: { FormFieldWrapper, FormPanel, Input },
    setup: () => ({ Send, ListTree }),
    template: `
      <div class="space-y-6">
        <FormPanel title="Renginio nustatymai" :icon="ListTree" collapsible summary="VU SA · Tik LT">
          <FormFieldWrapper id="story-organizer" label="Organizatorius"><Input id="story-organizer" model-value="VU SA" /></FormFieldWrapper>
        </FormPanel>
        <FormPanel title="Papildomi nustatymai" :icon="Send" collapsible :open="true">
          <FormFieldWrapper id="story-topics" label="Temos"><Input id="story-topics" /></FormFieldWrapper>
        </FormPanel>
      </div>
    `,
  }),
});

/** Settings saved with the form. The rows draw their own hairlines, so the panel is `flush`. */
export const CheckboxRows = meta.story({
  render: () => ({
    components: { FormCheckboxRow, FormPanel },
    setup() {
      const breadcrumbs = ref(true);
      const toc = ref(false);

      return { ListTree, breadcrumbs, toc };
    },
    template: `
      <FormPanel title="Rodymo nustatymai" :icon="ListTree" flush>
        <FormCheckboxRow v-model="breadcrumbs" label="Rodyti puslapio kelią" hint="„Pradžia / … / Puslapis“ navigacija viršuje." />
        <FormCheckboxRow v-model="toc" label="Rodyti turinio lentelę" />
      </FormPanel>
    `,
  }),
});

/** Only for a setting that applies at once, without Išsaugoti. */
export const ToggleRows = meta.story({
  render: () => ({
    components: { FormPanel, FormToggleRow },
    setup() {
      const breadcrumbs = ref(true);
      const toc = ref(false);

      return { ListTree, breadcrumbs, toc };
    },
    template: `
      <FormPanel title="Rodymo nustatymai" :icon="ListTree" flush>
        <FormToggleRow v-model="breadcrumbs" label="Rodyti puslapio kelią" hint="„Pradžia / … / Puslapis“ navigacija viršuje." />
        <FormToggleRow v-model="toc" label="Rodyti turinio lentelę" />
      </FormPanel>
    `,
  }),
});

/** Interactive panel controls; switch `invalid` on while collapsed to see it open automatically. */
export const Playground = meta
  .type<{
    args: {
      title: string;
      description: string;
      summary: string;
      count: number | undefined;
      collapsible: boolean;
      flush: boolean;
      invalid: boolean;
    };
  }>()
  .story({
    argTypes: {
      title: { control: 'text' },
      description: { control: 'text' },
      summary: { control: 'text' },
      count: { control: 'number' },
      collapsible: { control: 'boolean' },
      flush: { control: 'boolean' },
      invalid: { control: 'boolean' },
    },
    args: {
      title: 'Renginio nustatymai',
      description: 'Matoma vusa.lt renginio puslapyje.',
      summary: 'VU SA · Tik LT',
      count: 2,
      collapsible: true,
      flush: false,
      invalid: false,
    },
    parameters: {
      controls: {
        include: ['title', 'description', 'summary', 'count', 'collapsible', 'flush', 'invalid'],
      },
    },
    render: (args) => ({
      components: { FormCheckboxRow, FormFieldWrapper, FormPanel, Input },
      setup() {
        const organizer = ref('VU SA');
        const showBreadcrumbs = ref(true);
        const showToc = ref(false);

        return { args, ListTree, organizer, showBreadcrumbs, showToc };
      },
      template: `
      <FormPanel
        :title="args.title"
        :description="args.description || undefined"
        :summary="args.summary || undefined"
        :count="args.count"
        :icon="ListTree"
        :collapsible="args.collapsible"
        :flush="args.flush"
        :invalid="args.invalid"
      >
        <template v-if="args.flush">
          <FormCheckboxRow v-model="showBreadcrumbs" label="Rodyti puslapio kelią" />
          <FormCheckboxRow v-model="showToc" label="Rodyti turinio lentelę" />
        </template>
        <FormFieldWrapper
          v-else
          id="panel-playground-organizer"
          label="Organizatorius"
          :error="args.invalid ? 'Nurodyk renginio organizatorių.' : undefined"
        >
          <Input id="panel-playground-organizer" v-model="organizer" :aria-invalid="args.invalid || undefined" />
        </FormFieldWrapper>
      </FormPanel>
    `,
    }),
  });

/** Starts collapsed with a summary, but an invalid field forces the panel open so the error is reachable. */
export const CollapsedWithError = meta.story({
  render: () => ({
    components: { FormFieldWrapper, FormPanel, Input },
    setup() {
      const open = ref(false);

      return { ListTree, open };
    },
    template: `
      <FormPanel
        v-model:open="open"
        title="Renginio nustatymai"
        :icon="ListTree"
        collapsible
        summary="VU SA · Tik LT"
        invalid
      >
        <FormFieldWrapper
          id="panel-error-organizer"
          label="Organizatorius"
          error="Organizatoriaus pavadinimas privalomas."
        >
          <Input id="panel-error-organizer" model-value="" aria-invalid="true" />
        </FormFieldWrapper>
      </FormPanel>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await expect(
      within(canvasElement).getByText('Organizatoriaus pavadinimas privalomas.'),
    ).toBeVisible();
  },
});
