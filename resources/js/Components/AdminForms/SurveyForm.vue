<template>
  <FormPage
    :title="pageTitle"
    :bar-title
    :entity-type="ModelEnum.SURVEY"
    required-note
    :back-href="isEditing && survey?.id ? route('surveys.show', survey.id) : route('surveys.index')"
    :back-label="isEditing ? $t('surveys.back_to_survey') : $t('surveys.title')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    :mode="isEditing ? 'edit' : 'create'"
    :locale="activeLocale"
    :available-locales="['lt', 'en']"
    :missing-locale-counts
    @update:locale="activeLocale = $event"
    @submit="submit"
  >
    <SurveyStartTemplateField
      v-if="!isEditing"
      v-model="form.survey_template_version_id"
      v-model:loading="templateLoading"
      :tenant-id="form.tenant_id"
      :error="form.errors.survey_template_version_id"
      :has-prefill-conflict="Boolean(pendingTemplateSettings)"
      @loaded="onTemplateSettingsLoaded"
      @cleared="resetUntouched"
      @keep-mine="pendingTemplateSettings = null"
      @use-template="applyAllTemplateSettings"
    />

    <FormFieldWrapper
      id="survey-name"
      :label="$t('surveys.fields.name')"
      :required="activeLocale === 'lt'"
      :error="form.errors[`name.${activeLocale}`] ?? form.errors.name"
    >
      <Input
        id="survey-name"
        v-model="form.name[activeLocale]"
        variant="surface"
      />
      <OtherLocaleText :value="form.name" :locale="activeLocale" />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="survey-description"
      :label="$t('surveys.fields.description')"
      :error="form.errors[`description.${activeLocale}`] ?? form.errors.description"
    >
      <Textarea
        id="survey-description"
        :model-value="form.description[activeLocale]"
        variant="surface"
        rows="3"
        @update:model-value="onDescriptionInput"
      />
      <OtherLocaleText :value="form.description" :locale="activeLocale" />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="survey-welcome-text"
      :label="$t('surveys.fields.welcome_text')"
      :hint="$t('surveys.helpers.welcome_text')"
      :error="form.errors[`welcome_text.${activeLocale}`] ?? form.errors.welcome_text"
    >
      <Textarea
        id="survey-welcome-text"
        :model-value="form.welcome_text[activeLocale]"
        variant="surface"
        rows="3"
        @update:model-value="onWelcomeInput"
      />
      <OtherLocaleText :value="form.welcome_text" :locale="activeLocale" />
    </FormFieldWrapper>

    <template #aside>
      <FormPanel :title="$t('surveys.sections.settings')" :icon="SlidersHorizontal">
        <TenantSelectField
          id="survey-tenant"
          v-model="form.tenant_id"
          :tenants="assignableTenants"
          :error="form.errors.tenant_id"
        />

        <FormFieldWrapper
          id="survey-starts-at"
          :label="$t('surveys.fields.starts_at')"
          :error="form.errors.starts_at"
        >
          <DateTimePicker
            id="survey-starts-at"
            variant="popover"
            clearable
            wall-clock
            :model-value="startsAtDate"
            :minute-step="5"
            @update:model-value="onStartsAtChange"
          />
        </FormFieldWrapper>

        <FormFieldWrapper
          id="survey-ends-at"
          :label="$t('surveys.fields.ends_at')"
          :error="form.errors.ends_at"
        >
          <DateTimePicker
            id="survey-ends-at"
            variant="popover"
            clearable
            wall-clock
            :model-value="endsAtDate"
            :minute-step="5"
            @update:model-value="onEndsAtChange"
          />
        </FormFieldWrapper>
      </FormPanel>

      <FormPanel :title="$t('surveys.sections.privacy')" :icon="ShieldCheck" flush>
        <FormToggleRow
          :model-value="form.is_anonymous"
          :label="$t('surveys.fields.is_anonymous')"
          :hint="$t('surveys.helpers.anonymous')"
          @update:model-value="onAnonymousChange"
        />

        <div class="flex min-h-11 items-start gap-2.5 border-t border-border px-4 py-3 text-sm">
          <Checkbox
            id="survey-is-listed"
            :model-value="form.is_listed"
            class="mt-0.5 shrink-0"
            data-testid="survey-is-listed"
            @update:model-value="form.is_listed = $event === true"
          />
          <label for="survey-is-listed" class="min-w-0 cursor-pointer">
            <span class="block font-medium text-foreground">
              {{ $t('surveys.fields.is_listed') }}
            </span>
            <span class="mt-0.5 block text-xs text-muted-foreground">
              {{ $t('surveys.helpers.is_listed') }}
            </span>
          </label>
        </div>
      </FormPanel>
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm, type InertiaForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ShieldCheck, SlidersHorizontal } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';

import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormPanel, FormToggleRow } from '@/Components/Patterns';
import {
  emptyLocalizedText,
  OtherLocaleText,
  SurveyStartTemplateField,
  type LocalizedText,
  type SurveyEdit,
  type SurveyLocale,
  type SurveyTreeSettings,
  type TenantOption,
} from '@/Components/Surveys';
import { Checkbox } from '@/Components/ui/checkbox';
import { DateTimePicker } from '@/Components/ui/date-picker';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { ModelEnum } from '@/Types/enums';
import { getZonedParts, parseDate, toNaiveDateTimeString } from '@/Utils/dateTime';

import FormFieldWrapper from './FormFieldWrapper.vue';
import TenantSelectField, { pickDefaultTenantId } from './TenantSelectField.vue';

export interface SurveyFormData {
  tenant_id: number | null;
  survey_template_version_id: string | null;
  name: LocalizedText;
  description: LocalizedText;
  welcome_text: LocalizedText;
  starts_at: string | null;
  ends_at: string | null;
  is_anonymous: boolean;
  is_listed: boolean;
}

const props = withDefaults(defineProps<{
  survey?: Partial<SurveyEdit>;
  assignableTenants: TenantOption[];
}>(), {
  survey: undefined,
});

const emit = defineEmits<(event: 'submit:form', form: InertiaForm<SurveyFormData>) => void>();

const isEditing = computed(() => Boolean(props.survey?.id));
const activeLocale = ref<SurveyLocale>('lt');

const form = useForm<SurveyFormData>({
  tenant_id: props.survey?.tenant_id ?? pickDefaultTenantId(props.assignableTenants),
  survey_template_version_id: null,
  name: emptyLocalizedText(props.survey?.name),
  description: emptyLocalizedText(props.survey?.description),
  welcome_text: emptyLocalizedText(props.survey?.welcome_text),
  starts_at: props.survey?.starts_at ?? null,
  ends_at: props.survey?.ends_at ?? null,
  is_anonymous: props.survey?.is_anonymous ?? true,
  is_listed: props.survey?.is_listed ?? false,
});

const touched = reactive({
  description: false,
  welcome_text: false,
  is_anonymous: false,
});

const templateLoading = ref(false);
const pendingTemplateSettings = ref<SurveyTreeSettings | null>(null);

function onDescriptionInput(value: string | number): void {
  form.description[activeLocale.value] = String(value);
  touched.description = true;
}

function onWelcomeInput(value: string | number): void {
  form.welcome_text[activeLocale.value] = String(value);
  touched.welcome_text = true;
}

function onAnonymousChange(value: boolean): void {
  form.is_anonymous = value;
  touched.is_anonymous = true;
}

function textDiffers(a: LocalizedText, b: LocalizedText): boolean {
  return a.lt !== b.lt || a.en !== b.en;
}

function onTemplateSettingsLoaded(settings: SurveyTreeSettings | null): void {
  pendingTemplateSettings.value = null;
  if (!settings) {
    return;
  }

  let hasConflict = false;
  if (!touched.description) {
    form.description = emptyLocalizedText(settings.description);
  }
  else if (textDiffers(form.description, emptyLocalizedText(settings.description))) {
    hasConflict = true;
  }

  if (!touched.welcome_text) {
    form.welcome_text = emptyLocalizedText(settings.welcome_text);
  }
  else if (textDiffers(form.welcome_text, emptyLocalizedText(settings.welcome_text))) {
    hasConflict = true;
  }

  if (!touched.is_anonymous) {
    form.is_anonymous = Boolean(settings.is_anonymous);
  }
  else if (form.is_anonymous !== Boolean(settings.is_anonymous)) {
    hasConflict = true;
  }

  if (hasConflict) {
    pendingTemplateSettings.value = settings;
  }
}

/** Without a template its values go too; a non-anonymous one must not leave its setting behind. */
function resetUntouched(): void {
  pendingTemplateSettings.value = null;
  if (!touched.description) {
    form.description = emptyLocalizedText(props.survey?.description);
  }
  if (!touched.welcome_text) {
    form.welcome_text = emptyLocalizedText(props.survey?.welcome_text);
  }
  if (!touched.is_anonymous) {
    form.is_anonymous = props.survey?.is_anonymous ?? true;
  }
}

function applyAllTemplateSettings(): void {
  const settings = pendingTemplateSettings.value;
  if (!settings) {
    return;
  }
  form.description = emptyLocalizedText(settings.description);
  form.welcome_text = emptyLocalizedText(settings.welcome_text);
  form.is_anonymous = Boolean(settings.is_anonymous);
  pendingTemplateSettings.value = null;
}

const WALL_CLOCK_RE = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?$/;

function wallClockToPickerDate(value: string | null): Date | null {
  if (!value) {
    return null;
  }

  const match = WALL_CLOCK_RE.exec(value.trim());
  if (match) {
    const [year, month, day, hour, minute, second] = match.slice(1, 7).map(part => Number(part ?? 0));
    return new Date(year!, month! - 1, day!, hour!, minute!, second!);
  }

  const parsed = parseDate(value);
  if (!parsed) {
    return null;
  }

  const parts = getZonedParts(parsed);
  return new Date(parts.year, parts.month - 1, parts.day, parts.hour, parts.minute, parts.second);
}

const startsAtDate = ref<Date | null>(wallClockToPickerDate(form.starts_at));
const endsAtDate = ref<Date | null>(wallClockToPickerDate(form.ends_at));

function onStartsAtChange(date: Date | null): void {
  startsAtDate.value = date;
  form.starts_at = date ? toNaiveDateTimeString(date) : null;
}

function onEndsAtChange(date: Date | null): void {
  endsAtDate.value = date;
  form.ends_at = date ? toNaiveDateTimeString(date) : null;
}

const pageTitle = computed(() =>
  form.name[activeLocale.value].trim()
  || form.name.lt.trim()
  || (isEditing.value ? $t('surveys.singular') : $t('surveys.actions.create')),
);

const barTitle = computed(() =>
  isEditing.value
    ? (props.survey?.name?.lt || props.survey?.name?.en || $t('surveys.singular'))
    : $t('surveys.actions.create'),
);

const missingLocaleCounts = computed(() => ({
  lt: form.name.lt.trim() === '' ? 1 : 0,
  en: form.name.en.trim() === '' ? 1 : 0,
}));

const fieldIds = {
  'survey_template_version_id': 'survey-template',
  'name.lt': 'survey-name',
  'name.en': 'survey-name',
  'description.lt': 'survey-description',
  'description.en': 'survey-description',
  'welcome_text.lt': 'survey-welcome-text',
  'welcome_text.en': 'survey-welcome-text',
  'tenant_id': 'survey-tenant',
  'starts_at': 'survey-starts-at',
  'ends_at': 'survey-ends-at',
};

function submit(): void {
  if (templateLoading.value) {
    return;
  }
  emit('submit:form', form);
}
</script>
