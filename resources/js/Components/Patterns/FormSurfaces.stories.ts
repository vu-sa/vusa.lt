import { ListTree, Send } from '@lucide/vue';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { openOverlay, OverlayTrigger } from '@/mocks/overlayStory';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import FormPanel from '@/Components/Patterns/FormPanel.vue';
import FormSection from '@/Components/Patterns/FormSection.vue';
import FormToggleRow from '@/Components/Patterns/FormToggleRow.vue';
import SheetForm from '@/Components/Patterns/SheetForm.vue';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';

/**
 * Full-page forms (`FormPage`), aside settings panels (`FormPanel` + `FormToggleRow`), slide-over
 * sheets (`SheetForm`), and destructive confirmations (`ConfirmDialog`).
 */
const meta = preview.meta({
  title: 'Admin/Patterns/Form Surfaces',
  component: FormPage,
  subcomponents: { FormSection, FormPanel, FormToggleRow, SheetForm, ConfirmDialog },
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' }, layout: 'fullscreen' },
});

export default meta;

const fields = (prefix: string) => `
  <FormSection title="Kas tai?" description="Pagrindinė pareigybės informacija.">
    <div class="space-y-1.5">
      <Label for="${prefix}-name">Pavadinimas</Label>
      <Input id="${prefix}-name" model-value="Pirmininkas" />
    </div>
  </FormSection>
  <FormSection title="Kur tai rodoma?" badge="Matoma vusa.lt" public-marker>
    <div class="space-y-1.5">
      <Label for="${prefix}-email">El. paštas</Label>
      <Input id="${prefix}-email" model-value="vusa@vusa.lt" />
    </div>
  </FormSection>
`;

export const EditForm = meta.story({
  render: () => ({
    components: { FormPage, FormSection, Input, Label },
    template: `<FormPage title="Pirmininkas" lead="VU SA MIF" back-href="/mano/duties" back-label="Pareigybės">${fields('edit-story')}</FormPage>`,
  }),
});

export const CreateFormWithErrors = meta.story({
  render: () => ({
    components: { FormPage, FormSection, Input, Label },
    template: `<FormPage title="Nauja pareigybė" mode="create" dirty :errors="{ name: 'Pavadinimas yra privalomas' }" :field-ids="{ name: 'create-story-name' }">${fields('create-story')}</FormPage>`,
  }),
});

/** Two-column page-form shape: fields on the left, grouped settings panels in the aside. */
export const FormWithAside = meta.story({
  render: () => ({
    components: { FormPage, FormFieldWrapper, FormPanel, FormToggleRow, Input },
    setup() {
      const breadcrumbs = ref(true);
      const toc = ref(false);

      return { Send, ListTree, breadcrumbs, toc };
    },
    template: `
      <FormPage title="Socialinės stipendijos" entity-type="page" :available-locales="[]" back-href="/mano/pages" back-label="Puslapiai"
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

/** Collapsible settings panels: closed shows a compact summary in the header. */
export const CollapsiblePanels = meta.story({
  render: () => ({
    components: { FormFieldWrapper, FormPanel, Input },
    setup: () => ({ Send, ListTree }),
    template: `
      <div class="max-w-sm space-y-6 p-6">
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

export const Sheet = meta.story({
  play: openOverlay,
  render: () => ({
    components: { OverlayTrigger, SheetForm, FormSection, Input, Label },
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Atidaryti formą"><SheetForm :open @update:open="setOpen" title="Priskirti narį" description="Pasirink narį ir nurodyk, nuo kada jis eina šias pareigas." save-label="Priskirti">
        <div class="space-y-1.5">
          <Label for="story-member">Narys</Label>
          <Input id="story-member" />
        </div>
        <template #danger-zone>
          <p class="text-sm text-muted-foreground">Pavojingi veiksmai — po laukais, ne apačioje.</p>
        </template>
      </SheetForm></OverlayTrigger>
    `,
  }),
});

export const EditSheet = meta.story({
  play: openOverlay,
  render: () => ({
    components: { OverlayTrigger, SheetForm, Input, Label },
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Atidaryti formą"><SheetForm :open @update:open="setOpen" title="Redaguoti žymą" description="Žymos duomenys ir išsaugojimo datos." created-at="2026-10-01T10:15:00Z" updated-at="2026-10-27T14:30:00Z">
        <div class="space-y-2">
          <Label for="story-tag">Pavadinimas</Label>
          <Input id="story-tag" model-value="Stipendijos" />
        </div>
      </SheetForm></OverlayTrigger>
    `,
  }),
});

/** Translatable fields follow one LT | EN switch, as on `FormPage`; the dot marks the language with gaps. */
export const SheetWithLanguages = meta.story({
  play: openOverlay,
  render: () => ({
    components: { OverlayTrigger, SheetForm, Input, Label },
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
        :locale-note="locale === 'en' ? 'Redaguoji anglišką versiją.' : undefined"
      >
        <div class="space-y-2">
          <Label for="story-tag-name">Pavadinimas</Label>
          <Input id="story-tag-name" v-model="name[locale]" />
        </div>
      </SheetForm></OverlayTrigger>
    `,
  }),
});

export const Confirm = meta.story({
  play: openOverlay,
  render: () => ({
    components: { ConfirmDialog, OverlayTrigger },
    template: `<OverlayTrigger v-slot="{ open, setOpen }" label="Ištrinti"><ConfirmDialog :open @update:open="setOpen" title="Ištrinti priskyrimą?" description="Pareigybės laikotarpis bus pašalintas." confirm-label="Ištrinti" destructive /></OverlayTrigger>`,
  }),
});
