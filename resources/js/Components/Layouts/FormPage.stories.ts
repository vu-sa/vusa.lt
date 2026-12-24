import { ListTree, Send } from '@lucide/vue';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { pageForm } from '@/mocks/formStory';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import FormPanel from '@/Components/Patterns/FormPanel.vue';
import FormCheckboxRow from '@/Components/Patterns/FormCheckboxRow.vue';
import { Input } from '@/Components/ui/input';

import FormPage from './FormPage.vue';

/** A record's full-page form. Fields follow the heading directly, and what a reader should know about one is in its hint. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/Building blocks/Page form',
  component: FormPage,
  globals: { surface: 'admin' },
});

export default meta;

const fields = (prefix: string, name: string, nameError = '') => `
  <FormFieldWrapper id="${prefix}-name" v-slot="{ controlAttrs }" label="Pavadinimas" required error="${nameError}">
    <Input id="${prefix}-name" v-bind="controlAttrs" model-value="${name}" />
  </FormFieldWrapper>
  <FormFieldWrapper id="${prefix}-email" label="El. paštas" hint="Matoma vusa.lt">
    <Input id="${prefix}-email" model-value="vusa@vusa.lt" />
  </FormFieldWrapper>
`;

export const Edit = meta.story({
  render: () => ({
    components: { FormFieldWrapper, FormPage, Input },
    template: `<FormPage title="MIF taryba" back-href="/mano/institutions" back-label="Institucijos" required-note>${fields('edit-story', 'MIF taryba')}</FormPage>`,
  }),
});

export const CreateWithErrors = meta.story({
  render: () => ({
    components: { FormFieldWrapper, FormPage, Input },
    template: `<FormPage title="Nauja institucija" mode="create" dirty required-note :errors="{ name: 'Pavadinimas yra privalomas' }" :field-ids="{ name: 'create-story-name' }">${fields('create-story', '', 'Pavadinimas yra privalomas')}</FormPage>`,
  }),
});

/** Two columns: fields on the left, grouped settings panels in the aside. */
export const WithAside = meta.story({
  render: () => ({
    components: { FormPage, FormFieldWrapper, FormCheckboxRow, FormPanel, Input },
    setup() {
      const breadcrumbs = ref(true);
      const toc = ref(false);

      return { Send, ListTree, breadcrumbs, toc };
    },
    template: `
      <FormPage title="Socialinės stipendijos" entity-type="page" back-href="/mano/pages" back-label="Puslapiai"
        lead="Atnaujink turinį, struktūrą ir paskelbimo būseną.">
        <FormFieldWrapper id="story-title" label="Pavadinimas" hint="Rodomas naršyklės skirtuke ir paieškoje." :char-count="22" :max-length="60">
          <Input id="story-title" model-value="Socialinės stipendijos" />
        </FormFieldWrapper>
        <template #aside>
          <FormPanel title="Paskelbimas" :icon="Send">
            <FormFieldWrapper id="story-parent" label="Tėvinis puslapis">
              <Input id="story-parent" model-value="Pagalba studentui" />
            </FormFieldWrapper>
          </FormPanel>
          <FormPanel title="Rodymo nustatymai" :icon="ListTree" flush>
            <FormCheckboxRow v-model="breadcrumbs" label="Rodyti puslapio kelią" hint="„Pradžia / … / Puslapis“ navigacija viršuje." />
            <FormCheckboxRow v-model="toc" label="Rodyti turinio lentelę" hint="Automatinis skyrių sąrašas šoninėje juostoje." />
          </FormPanel>
        </template>
      </FormPage>
    `,
  }),
});
