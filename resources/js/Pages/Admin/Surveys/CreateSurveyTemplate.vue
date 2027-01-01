<template>
  <FormPage
    :title="pageTitle"
    :bar-title="entityText('new', 'surveyTemplate')"
    :entity-type="ModelEnum.SURVEY"
    required-note
    :back-href="route('surveyTemplates.index')"
    :back-label="$t('surveys.template.back_to_templates')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    mode="create"
    :locale="activeLocale"
    :available-locales="LOCALES"
    :missing-locale-counts
    @update:locale="activeLocale = $event"
    @submit="submit"
  >
    <FormFieldWrapper
      id="template-kind"
      :label="$t('surveys.fields.kind')"
      required
      :error="form.errors.kind"
    >
      <RadioGroup
        :model-value="form.kind"
        @update:model-value="setKind"
        :aria-label="$t('surveys.fields.kind')"
        class="grid gap-3 sm:grid-cols-3"
        data-testid="template-kind-choices"
      >
        <label
          v-for="option in kindChoices"
          :key="option.value"
          class="flex min-h-11 cursor-pointer items-start gap-3 rounded-md border border-input p-3.5"
        >
          <RadioGroupItem
            :value="option.value"
            :data-testid="`template-kind-${option.value}`"
            class="mt-0.5"
          />
          <span>
            <span class="block text-sm font-semibold text-foreground">{{ option.title }}</span>
            <span class="block text-xs leading-relaxed text-muted-foreground">{{
              option.description
            }}</span>
          </span>
        </label>
      </RadioGroup>
    </FormFieldWrapper>

    <FormFieldWrapper
      id="template-name"
      :label="$t('forms.fields.title')"
      :required="activeLocale === 'lt'"
      :error="form.errors[`name.${activeLocale}`] ?? form.errors.name"
    >
      <Input
        id="template-name"
        :model-value="form.name[activeLocale]"
        @update:model-value="form.name[activeLocale] = String($event)"
        :placeholder="FIELD_EXAMPLES.surveyTemplate[activeLocale]"
        data-testid="template-name-input"
      />
      <OtherLocaleText :value="form.name" :locale="activeLocale" />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="template-category"
      :label="$t('reservations.resource.category')"
      :hint="$t('surveys.helpers.category')"
      :error="form.errors[`category.${activeLocale}`] ?? form.errors.category"
    >
      <Input
        id="template-category"
        :model-value="form.category[activeLocale]"
        @update:model-value="form.category[activeLocale] = String($event)"
        :placeholder="FIELD_EXAMPLES.surveyTemplateCategory[activeLocale]"
        data-testid="template-category-input"
      />
      <OtherLocaleText :value="form.category" :locale="activeLocale" />
    </FormFieldWrapper>

    <template #aside>
      <FormPanel :title="$t('settings.title')" :icon="SlidersHorizontal">
        <FormFieldWrapper
          id="template-tenant"
          :label="$t('forms.fields.tenant')"
          :required="!canShareGlobally"
          :hint="canShareGlobally ? $t('surveys.template.shared_hint') : undefined"
          :error="form.errors.tenant_id"
        >
          <NativeSelect
            id="template-tenant"
            :model-value="form.tenant_id !== null ? String(form.tenant_id) : ''"
            :options="tenantOptions"
            :placeholder="
              canShareGlobally
                ? $t('surveys.template.shared')
                : $t('forms.placeholders.select_tenant')
            "
            :placeholder-selectable="canShareGlobally"
            placeholder-value=""
            :error="Boolean(form.errors.tenant_id)"
            data-testid="template-tenant-select"
            @update:model-value="onTenantChange"
          />
        </FormFieldWrapper>
      </FormPanel>
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { SlidersHorizontal } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { pickDefaultTenantId } from '@/Components/AdminForms/TenantSelectField.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormPanel } from '@/Components/Patterns';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { RadioGroup, RadioGroupItem } from '@/Components/ui/radio-group';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';
import {
  emptyLocalizedText,
  OtherLocaleText,
  SURVEY_TEMPLATE_KIND_KEYS,
  type LocalizedText,
  type SurveyLocale,
  type SurveyTemplateKind,
  type TenantOption,
} from '@/Features/Admin/Surveys';
import { ModelEnum } from '@/Types/enums';
import { entityText } from '@/Utils/entityText';

const LOCALES: SurveyLocale[] = ['lt', 'en'];

const props = defineProps<{
  assignableTenants: TenantOption[];
  canShareGlobally: boolean;
}>();

const activeLocale = ref<SurveyLocale>('lt');

interface CreateTemplateFormData {
  kind: SurveyTemplateKind;
  name: LocalizedText;
  category: LocalizedText;
  tenant_id: number | null;
}

const form = useForm<CreateTemplateFormData>({
  kind: 'question',
  name: emptyLocalizedText(),
  category: emptyLocalizedText(),
  tenant_id: props.canShareGlobally ? null : pickDefaultTenantId(props.assignableTenants),
});

const kindChoices = computed(() =>
  (['question', 'section', 'survey'] as SurveyTemplateKind[]).map((kind) => ({
    value: kind,
    title:
      kind === 'survey'
        ? $t('surveys.template.kind_choice.survey')
        : $t(SURVEY_TEMPLATE_KIND_KEYS[kind]),
    description: $t(`surveys.template.kind_description.${kind}`),
  })),
);

function setKind(value: unknown): void {
  const match = kindChoices.value.find((choice) => choice.value === value);
  if (match) {
    form.kind = match.value;
  }
}

const tenantOptions = computed(() =>
  props.assignableTenants.map((tenant) => ({
    value: String(tenant.id),
    label: tenant.shortname,
  })),
);

const pageTitle = computed(
  () =>
    form.name[activeLocale.value].trim() ||
    form.name.lt.trim() ||
    entityText('new', 'surveyTemplate'),
);

const missingLocaleCounts = computed(() => ({
  lt: form.name.lt.trim() === '' ? 1 : 0,
  en: form.name.en.trim() === '' ? 1 : 0,
}));

const fieldIds = {
  kind: 'template-kind',
  'name.lt': 'template-name',
  'name.en': 'template-name',
  'category.lt': 'template-category',
  'category.en': 'template-category',
  tenant_id: 'template-tenant',
};

function onTenantChange(value: string | number | null | undefined): void {
  if (value === '' || value === null || value === undefined) {
    form.tenant_id = null;
    return;
  }
  const num = Number(value);
  form.tenant_id = Number.isFinite(num) ? num : null;
}

function submit(): void {
  form.post(route('surveyTemplates.store'));
}
</script>
