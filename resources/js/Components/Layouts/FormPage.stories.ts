import { ListTree, Send } from '@lucide/vue';
import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import FormCheckboxRow from '@/Components/Patterns/FormCheckboxRow.vue';
import FormPanel from '@/Components/Patterns/FormPanel.vue';
import { Input } from '@/Components/ui/input';
import { SingleSelect } from '@/Components/ui/single-select';
import { pageForm } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';

import FormPage from './FormPage.vue';

/** A record's full-page form. Fields follow the heading directly, and what a reader should know about one is in its hint. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin UI/Page layouts/Page form',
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

export const EscapeFromField = meta.story({
  tags: ['variant'],
  render: () => ({
    components: { FormFieldWrapper, FormPage, Input, SingleSelect },
    setup: () => ({
      units: [
        { id: 'vusa', label: 'VU SA' },
        { id: 'mif', label: 'VU SA MIF' },
      ],
    }),
    template: `
      <FormPage title="Institucija" back-href="/mano/institutions" back-label="Institucijos">
        ${fields('keyboard-story', 'MIF taryba')}
        <FormFieldWrapper id="keyboard-story-unit" label="Padalinys">
          <SingleSelect id="keyboard-story-unit" :model-value="null" :options="units" placeholder="Pasirinkti padalinį" />
        </FormFieldWrapper>
      </FormPage>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const field = canvas.getByRole('textbox', { name: /Pavadinimas/ });
    const address = window.location.href;
    await userEvent.click(field);
    await expect(document.activeElement).toBe(field);
    await userEvent.keyboard('{Escape}');
    await expect(document.activeElement).not.toBe(field);
    await expect(window.location.href).toBe(address);

    const combobox = canvas.getByRole('combobox', { name: 'Padalinys' });
    await userEvent.click(combobox);
    await screen.findByRole('option', { name: 'VU SA MIF' });
    await userEvent.keyboard('{Escape}');
    await waitFor(() => {
      expect(combobox).toHaveAttribute('aria-expanded', 'false');
      expect(document.activeElement).toBe(combobox);
    });
  },
});

export const ValidationFocus = meta.story({
  tags: ['variant'],
  globals: { viewport: { value: 'desktop', isRotated: false } },
  render: () => ({
    components: { FormFieldWrapper, FormPage, Input },
    setup() {
      const errors = ref<Record<string, string>>({});
      const submit = () => {
        errors.value = { 'name.lt': 'Įrašyk pavadinimą', publish_time: 'Nurodyk paskelbimo laiką' };
      };

      return { errors, submit };
    },
    template: `
      <div style="--shell-chrome-height: 4rem">
      <FormPage title="Nauja institucija" mode="create" :errors :field-ids="{ 'name.lt': 'validation-name' }" @submit="submit">
        ${fields('validation', '')}
        <div class="h-screen" aria-hidden="true" />
        <div data-slot="form-field">
          <label for="publish_time">Paskelbimo laikas</label>
          <button type="button">Kalendorius</button>
          <Input aria-label="Paskelbimo laikas" />
        </div>
      </FormPage>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const time = canvas.getByRole('textbox', { name: 'Paskelbimo laikas' });
    time.scrollIntoView({ block: 'center', behavior: 'instant' });
    const before = window.scrollY;
    await expect(before).toBeGreaterThan(0);

    await userEvent.click(screen.getByTestId('form-page-save'));
    const summary = await canvas.findByRole('alert');
    await waitFor(() => {
      expect(document.activeElement).toBe(summary);
      expect(window.scrollY).toBeLessThan(before);
      const rect = summary.getBoundingClientRect();
      // Below the shell's bar, which covers the top 4rem of the page.
      expect(rect.top).toBeGreaterThanOrEqual(64);
      expect(rect.top).toBeLessThan(window.innerHeight);
    });

    await userEvent.click(within(summary).getByRole('button', { name: 'Įrašyk pavadinimą' }));
    await expect(document.activeElement).toBe(canvas.getByRole('textbox', { name: /Pavadinimas/ }));

    await userEvent.click(
      within(summary).getByRole('button', { name: 'Nurodyk paskelbimo laiką' }),
    );
    await waitFor(() => {
      expect(document.activeElement).toBe(time);
      expect(time.getBoundingClientRect().top).toBeGreaterThan(0);
      expect(time.getBoundingClientRect().bottom).toBeLessThanOrEqual(window.innerHeight);
    });
  },
});
