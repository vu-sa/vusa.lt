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
        v-model="form.description[activeLocale]"
        variant="surface"
        rows="3"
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
        v-model="form.welcome_text[activeLocale]"
        variant="surface"
        rows="3"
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
          v-model="form.is_anonymous"
          :label="$t('surveys.fields.is_anonymous')"
          :hint="$t('surveys.helpers.anonymous')"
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
import { computed, ref } from 'vue';

import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormPanel, FormToggleRow } from '@/Components/Patterns';
import { emptyLocalizedText, OtherLocaleText, type LocalizedText, type SurveyEdit, type SurveyLocale, type TenantOption } from '@/Components/Surveys';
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

const emit = defineEmits<{
  (event: 'submit:form', form: InertiaForm<SurveyFormData>): void;
}>();

const isEditing = computed(() => Boolean(props.survey?.id));
const activeLocale = ref<SurveyLocale>('lt');

const form = useForm<SurveyFormData>({
  tenant_id: props.survey?.tenant_id ?? pickDefaultTenantId(props.assignableTenants),
  name: emptyLocalizedText(props.survey?.name),
  description: emptyLocalizedText(props.survey?.description),
  welcome_text: emptyLocalizedText(props.survey?.welcome_text),
  starts_at: props.survey?.starts_at ?? null,
  ends_at: props.survey?.ends_at ?? null,
  is_anonymous: props.survey?.is_anonymous ?? true,
  is_listed: props.survey?.is_listed ?? false,
});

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
  emit('submit:form', form);
}
</script>
