import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { openOverlay, OverlayTrigger } from '@/mocks/overlayStory';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { Input } from '@/Components/ui/input';

import SheetForm from './SheetForm.vue';

/** A short form over its list or record, with the same fields and labels as a full-page form. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin/Forms/Building blocks/Sheet form',
  component: SheetForm,
  globals: { surface: 'admin' },
});

export default meta;

export const Create = meta.story({
  play: openOverlay,
  render: () => ({
    components: { FormFieldWrapper, Input, OverlayTrigger, SheetForm },
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Atidaryti formą"><SheetForm :open @update:open="setOpen" title="Nauja žyma" description="Žyma padeda susieti panašų svetainės turinį." required-note>
        <FormFieldWrapper id="story-new-name" label="Pavadinimas" required>
          <Input id="story-new-name" />
        </FormFieldWrapper>
        <FormFieldWrapper id="story-new-alias" label="Alias" hint="Trumpa nuorodos dalis naudojama ten, kur reikia pastovaus adreso.">
          <Input id="story-new-alias" />
        </FormFieldWrapper>
      </SheetForm></OverlayTrigger>
    `,
  }),
});

export const Edit = meta.story({
  play: openOverlay,
  render: () => ({
    components: { FormFieldWrapper, Input, OverlayTrigger, SheetForm },
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Atidaryti formą"><SheetForm :open @update:open="setOpen" title="Redaguoti žymą" created-at="2026-10-01T10:15:00Z" updated-at="2026-10-27T14:30:00Z">
        <FormFieldWrapper id="story-tag" label="Pavadinimas">
          <Input id="story-tag" model-value="Stipendijos" />
        </FormFieldWrapper>
        <template #danger-zone>
          <p class="text-sm text-muted-foreground">Pavojingi veiksmai — po laukais, ne apačioje.</p>
        </template>
      </SheetForm></OverlayTrigger>
    `,
  }),
});

/** Translatable fields follow one LT | EN switch, as on `FormPage`; the dot marks the language with gaps. */
export const WithLanguages = meta.story({
  play: openOverlay,
  render: () => ({
    components: { FormFieldWrapper, Input, OverlayTrigger, SheetForm },
    setup() {
      const locale = ref<'lt' | 'en'>('lt');
      const name = ref({ lt: 'Stipendijos', en: '' });

      return { locale, name };
    },
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Atidaryti formą"><SheetForm
        :open
        @update:open="setOpen"
        title="Redaguoti žymą"
        v-model:locale="locale"
        :available-locales="['lt', 'en']"
        :missing-locale-counts="{ lt: name.lt ? 0 : 1, en: name.en ? 0 : 1 }"
      >
        <FormFieldWrapper id="story-tag-name" label="Pavadinimas">
          <Input id="story-tag-name" v-model="name[locale]" />
        </FormFieldWrapper>
      </SheetForm></OverlayTrigger>
    `,
  }),
});

/** With unsaved edits, closing by Atšaukti, Esc or the overlay asks first. */
export const DiscardChanges = meta.story({
  play: async ({ canvasElement }) => {
    await openOverlay({ canvasElement });
    const sheet = within(await screen.findByRole('dialog', { name: 'Redaguoti žymą' }));
    await userEvent.type(sheet.getByRole('textbox', { name: 'Pavadinimas' }), ' ir parama');
    await userEvent.click(sheet.getByRole('button', { name: 'Atšaukti' }));
    const prompt = await screen.findByRole('alertdialog', { name: 'Uždaryti neišsaugojus?' });
    await waitFor(() => expect(prompt).toBeVisible());
  },
  render: () => ({
    components: { FormFieldWrapper, Input, OverlayTrigger, SheetForm },
    setup() {
      const name = ref('Stipendijos');

      return { name };
    },
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Atidaryti formą"><SheetForm :open @update:open="setOpen" title="Redaguoti žymą" :dirty="name !== 'Stipendijos'">
        <FormFieldWrapper id="story-dirty-tag" label="Pavadinimas">
          <Input id="story-dirty-tag" v-model="name" />
        </FormFieldWrapper>
      </SheetForm></OverlayTrigger>
    `,
  }),
});
