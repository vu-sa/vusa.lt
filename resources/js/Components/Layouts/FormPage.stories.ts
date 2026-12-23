import { ListTree, Send } from '@lucide/vue';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { pageForm } from '@/mocks/formStory';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import FormPanel from '@/Components/Patterns/FormPanel.vue';
import FormSection from '@/Components/Patterns/FormSection.vue';
import FormToggleRow from '@/Components/Patterns/FormToggleRow.vue';
import { Input } from '@/Components/ui/input';

import FormPage from './FormPage.vue';

/** A record's full-page form. The main fields follow the heading directly; `FormSection` titles only a group that differs from them. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/Building blocks/Page form',
  component: FormPage,
  subcomponents: { FormSection },
  globals: { surface: 'admin' },
});

export default meta;

const fields = (prefix: string, name: string, nameError = '') => `
  <FormFieldWrapper id="${prefix}-name" label="Pavadinimas" required error="${nameError}">
    <Input id="${prefix}-name" model-value="${name}" />
  </FormFieldWrapper>
  <FormSection title="Kur tai rodoma?" badge="Matoma vusa.lt" public-marker>
    <FormFieldWrapper id="${prefix}-email" label="El. paštas">
      <Input id="${prefix}-email" model-value="vusa@vusa.lt" />
    </FormFieldWrapper>
  </FormSection>
`;

export const Edit = meta.story({
  render: () => ({
    components: { FormFieldWrapper, FormPage, FormSection, Input },
    template: `<FormPage title="Pirmininkas" lead="VU SA MIF" back-href="/mano/duties" back-label="Pareigybės" required-note>${fields('edit-story', 'Pirmininkas')}</FormPage>`,
  }),
});

export const CreateWithErrors = meta.story({
  render: () => ({
    components: { FormFieldWrapper, FormPage, FormSection, Input },
    template: `<FormPage title="Nauja pareigybė" mode="create" dirty required-note :errors="{ name: 'Pavadinimas yra privalomas' }" :field-ids="{ name: 'create-story-name' }">${fields('create-story', '', 'Pavadinimas yra privalomas')}</FormPage>`,
  }),
});

/** Two columns: fields on the left, grouped settings panels in the aside. */
export const WithAside = meta.story({
  render: () => ({
    components: { FormPage, FormFieldWrapper, FormPanel, FormToggleRow, Input },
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
            <FormToggleRow v-model="breadcrumbs" label="Rodyti puslapio kelią" hint="„Pradžia / … / Puslapis“ navigacija viršuje." />
            <FormToggleRow v-model="toc" label="Rodyti turinio lentelę" hint="Automatinis skyrių sąrašas šoninėje juostoje." />
          </FormPanel>
        </template>
      </FormPage>
    `,
  }),
});
