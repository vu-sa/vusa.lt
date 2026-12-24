import { ListTree, Send } from '@lucide/vue';
import { ref } from 'vue';

import preview from '#storybook/preview';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { Input } from '@/Components/ui/input';

import FormCheckboxRow from './FormCheckboxRow.vue';
import FormPanel from './FormPanel.vue';
import FormToggleRow from './FormToggleRow.vue';

/** A titled group of settings, mostly in a form's side column. */
const meta = preview.meta({
  title: 'Admin/Forms/Building blocks/Panel',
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
