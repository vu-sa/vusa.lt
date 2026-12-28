<template>
  <FormPage
    :title="localizedTitle || (isCreate ? entityText('new', typeKind) : $t('Tipas'))"
    :bar-title="
      isCreate
        ? entityText('new', typeKind)
        : getTranslatedValue(type.title, undefined, $t('Tipas'))
    "
    :entity-type
    required-note
    :back-href="route(`${resource}.index`)"
    :back-label="$t(`types.${typeKind}.title`)"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    :mode="isCreate ? 'create' : 'edit'"
    :locale="activeLocale"
    :available-locales="['lt', 'en']"
    :missing-locale-counts
    :created-at="!isCreate ? (type?.created_at as string | undefined) : undefined"
    :updated-at="!isCreate ? (type?.updated_at as string | undefined) : undefined"
    :activity-subject="!isCreate && form.id ? { type: typeKind, id: String(form.id) } : undefined"
    @update:locale="activeLocale = $event"
    @submit="$emit('submit:form', form)"
  >
    <div class="space-y-4">
      <FormFieldWrapper
        id="title"
        :label="$t('forms.fields.name')"
        required
        :error="form.errors[`title.${activeLocale}`]"
      >
        <Input
          id="title"
          v-model="form.title[activeLocale]"
          :placeholder="$t(`types.${typeKind}.example`)"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        v-if="typeKind === 'institutionType'"
        id="short_name"
        :label="$t('forms.fields.short_name')"
        :error="form.errors[`short_name.${activeLocale}`]"
      >
        <Input
          id="short_name"
          v-model="form.short_name[activeLocale]"
          class="max-w-48"
          placeholder="SPK"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="description"
        :label="$t('forms.fields.description')"
        :error="form.errors[`description.${activeLocale}`]"
      >
        <TiptapEditor
          v-if="editorReady"
          :key="activeLocale"
          v-model="form.description[activeLocale]"
          :lang="activeLocale"
          tools="description"
          html
        />
      </FormFieldWrapper>
    </div>

    <FormSection
      v-if="typeKind === 'institutionType'"
      :title="$t('forms.sections.institution_settings')"
    >
      <FormFieldWrapper
        id="governance_scope"
        :label="$t('forms.fields.governance_scope')"
        :hint="$t('forms.helpers.governance_scope_hint')"
      >
        <NativeSelect
          id="governance_scope"
          v-model="governanceScope"
          :options="governanceScopeOptions"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="meeting_kind"
        :label="$t('forms.fields.meeting_kind')"
        :hint="$t('forms.helpers.meeting_kind_hint')"
      >
        <NativeSelect id="meeting_kind" v-model="meetingKind" :options="meetingKindOptions()" />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="meeting_periodicity_days"
        :label="$t('forms.fields.meeting_periodicity_days')"
        :hint="$t('forms.helpers.meeting_periodicity_hint')"
      >
        <NumberField v-model="extraAttributesPeriodicityDays" :min="1" :max="365" />
      </FormFieldWrapper>

      <FormFieldWrapper
        v-if="agendaTemplates.length"
        id="agenda_templates"
        :label="$t('agenda_templates.ui.type_field')"
        :hint="$t('agenda_templates.ui.type_hint')"
        :error="agendaTemplatesError"
      >
        <div id="agenda_templates" role="group" :aria-label="$t('agenda_templates.ui.type_field')">
          <CollectionRowList
            :items="agendaTemplates"
            :item-key="(template) => template.key"
            frame="panel"
          >
            <template #default="{ item: template }">
              <div class="flex items-center">
                <FormCheckboxRow
                  class="min-w-0 flex-1 border-b-0"
                  :label="template.label"
                  :model-value="selectedTemplates.includes(template.key)"
                  :data-testid="`agenda-template-row-${template.key}`"
                  @update:model-value="toggleTemplate(template.key, $event)"
                />
                <Button
                  type="button"
                  variant="ghost"
                  size="icon"
                  class="mr-1 shrink-0"
                  :aria-label="`${$t('agenda_templates.ui.view')}: ${template.label}`"
                  :title="$t('agenda_templates.ui.view')"
                  :data-testid="`agenda-template-view-${template.key}`"
                  @click="viewTemplate(template)"
                >
                  <Eye class="size-4" />
                </Button>
              </div>
            </template>
          </CollectionRowList>
        </div>
      </FormFieldWrapper>
    </FormSection>

    <template #aside>
      <FormPanel :title="$t('forms.sections.type_parameters')" :icon="SlidersHorizontal">
        <FormFieldWrapper
          id="parent_id"
          :label="$t('forms.fields.parent_type')"
          :error="form.errors.parent_id"
        >
          <TypeTreeSelect
            id="parent_id"
            v-model="form.parent_id"
            :types="contentTypes"
            :exclude="form.id ? [form.id] : undefined"
            :placeholder="$t('Nėra')"
            placeholder-selectable
          />
        </FormFieldWrapper>
      </FormPanel>
    </template>

    <template v-if="typeKind === 'institutionType'" #advanced>
      <FormFieldWrapper
        id="slug"
        :label="$t('forms.fields.technical_slug')"
        :hint="$t('forms.helpers.technical_slug_hint')"
        :error="form.errors.slug"
      >
        <Input id="slug" v-model="form.slug" type="text" placeholder="turinio-tipas" />
      </FormFieldWrapper>
    </template>
    <AgendaTemplateSheet
      v-if="viewedTemplate"
      v-model:open="templateSheetOpen"
      :schema="viewedTemplate"
    />
  </FormPage>
</template>

<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { Eye, SlidersHorizontal } from '@lucide/vue';
import { isLoaded, loadLanguageAsync, trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, ref } from 'vue';

import { TypeTreeSelect } from '@/Components/AdminForms/TypeTree';
import AgendaTemplateSheet from '@/Components/AgendaItems/AgendaTemplateSheet.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import FormCheckboxRow from '@/Components/Patterns/FormCheckboxRow.vue';
import FormPanel from '@/Components/Patterns/FormPanel.vue';
import FormSection from '@/Components/Patterns/FormSection.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { NumberField } from '@/Components/ui/number-field';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { meetingKindOptions } from '@/Constants/meetingKinds';
import type { AgendaTemplateSchema } from '@/Types/AgendaTemplate';
import { InstitutionScope, MeetingKind, ModelEnum } from '@/Types/enums';
import { entityText } from '@/Utils/entityText';

import TiptapEditor from '../TipTap/TiptapEditor.vue';
import FormFieldWrapper from './FormFieldWrapper.vue';

defineEmits<(event: 'submit:form', form: unknown) => void>();

const props = withDefaults(
  defineProps<{
    typeKind: 'institutionType' | 'dutyType';
    type: App.Entities.InstitutionType | App.Entities.DutyType;
    contentTypes: Array<{
      id: number;
      parent_id?: number | null;
      title: string | { lt?: string; en?: string } | null;
    }>;
    rememberKey?: string;
    /** Every template defined in code; institution types choose which of them they offer. */
    agendaTemplates?: AgendaTemplateSchema[];
  }>(),
  {
    rememberKey: undefined,
    agendaTemplates: () => [],
  },
);

const resource = props.typeKind === 'institutionType' ? 'institutionTypes' : 'dutyTypes';
const entityType =
  props.typeKind === 'institutionType' ? ModelEnum.INSTITUTION_TYPE : ModelEnum.DUTY_TYPE;

const isCreate = computed(() => Boolean(props.rememberKey));
const activeLocale = ref<'lt' | 'en'>('lt');
const interfaceLocale = String(usePage().props.app.locale);
const editorReady = ref(isLoaded(interfaceLocale));
onMounted(async () => {
  await loadLanguageAsync(interfaceLocale);
  editorReady.value = true;
});

const fieldIds = {
  'title.lt': 'title',
  'title.en': 'title',
  'short_name.lt': 'short_name',
  'short_name.en': 'short_name',
  'description.lt': 'description',
  'description.en': 'description',
  parent_id: 'parent_id',
  slug: 'slug',
};

interface Translations {
  lt: string;
  en: string;
}
interface TypeExtraAttributes {
  governance_scope?: string | null;
  meeting_kind?: string | null;
  meeting_periodicity_days?: number | undefined;
}
interface TypeFormData {
  id: number | null;
  parent_id: number | null;
  title: Translations;
  short_name: Translations;
  description: Translations;
  slug: string;
  extra_attributes: TypeExtraAttributes;
}

/** `description` may be null or missing a locale; the editor binds `.lt` / `.en` directly. */
const asTranslations = (value: unknown): Translations => ({
  lt: '',
  en: '',
  ...(value && typeof value === 'object' ? (value as Partial<Translations>) : {}),
});

const rawType = props.type as Partial<App.Entities.InstitutionType>;
const initialData: TypeFormData = {
  id: rawType.id ?? null,
  parent_id: rawType.parent_id ?? null,
  title: asTranslations(props.type.title),
  short_name: asTranslations(rawType.short_name),
  description: asTranslations(props.type.description),
  slug: rawType.slug ?? '',
  extra_attributes:
    rawType.extra_attributes &&
    typeof rawType.extra_attributes === 'object' &&
    !Array.isArray(rawType.extra_attributes)
      ? (rawType.extra_attributes as TypeExtraAttributes)
      : {},
};

const form = props.rememberKey
  ? useForm<TypeFormData>(props.rememberKey, initialData)
  : useForm<TypeFormData>(initialData);

/** `__inherit__` stands in for a null scope: the type takes its parent's. */
const INHERIT = '__inherit__';

const governanceScopeOptions = [
  { value: INHERIT, label: $t('forms.options.governance_scope_inherit') },
  { value: InstitutionScope.Vusa, label: $t('forms.options.governance_scope_vusa') },
  { value: InstitutionScope.University, label: $t('forms.options.governance_scope_vu') },
  { value: InstitutionScope.National, label: $t('forms.options.governance_scope_national') },
  {
    value: InstitutionScope.International,
    label: $t('forms.options.governance_scope_international'),
  },
];

const governanceScope = computed({
  get: () => form.extra_attributes?.governance_scope ?? INHERIT,
  set: (value: string) => {
    form.extra_attributes = {
      ...(form.extra_attributes ?? {}),
      governance_scope: value === INHERIT ? null : value,
    };
  },
});

const meetingKind = computed({
  get: () => form.extra_attributes?.meeting_kind ?? MeetingKind.Sitting,
  set: (value: string) => {
    form.extra_attributes = { ...(form.extra_attributes ?? {}), meeting_kind: value };
  },
});

// The form's precognitive type loses `extra_attributes`, so the field reads it through this narrow view.
const extraAttributesForm = form as unknown as {
  extra_attributes: { agenda_templates?: string[] | null } | null;
  errors: Record<string, string | undefined>;
};

const selectedTemplates = computed(
  () => extraAttributesForm.extra_attributes?.agenda_templates ?? [],
);
const agendaTemplatesError = computed(
  () =>
    Object.entries(extraAttributesForm.errors).find(([key]) =>
      key.startsWith('extra_attributes.agenda_templates'),
    )?.[1],
);

const toggleTemplate = (key: string, enabled: boolean) => {
  extraAttributesForm.extra_attributes = {
    ...(extraAttributesForm.extra_attributes ?? {}),
    agenda_templates: enabled
      ? [...selectedTemplates.value, key]
      : selectedTemplates.value.filter((value) => value !== key),
  };
};

const templateSheetOpen = ref(false);
const viewedTemplate = ref<AgendaTemplateSchema | null>(null);
const viewTemplate = (template: AgendaTemplateSchema) => {
  viewedTemplate.value = template;
  templateSheetOpen.value = true;
};

const extraAttributesPeriodicityDays = computed({
  get: () => form.extra_attributes?.meeting_periodicity_days ?? undefined,
  set: (value) => {
    if (!form.extra_attributes) {
      form.extra_attributes = {};
    }
    form.extra_attributes = {
      ...form.extra_attributes,
      meeting_periodicity_days: value,
    };
  },
});

const localizedTitle = computed(() => getTranslatedValue(form.title));

const missingLocaleCounts = computed(() => ({
  lt: [form.title?.lt].filter((value) => !value).length,
  en: [form.title?.en].filter((value) => !value).length,
}));
</script>
