<template>
  <FormPage
    :title="pageTitle"
    :bar-title
    required-note
    :back-href="route('surveyQuestionTemplates.index')"
    :back-label="$t('surveys.question_bank')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="formErrors"
    :field-ids
    :mode="isEditing ? 'edit' : 'create'"
    :locale="activeLocale"
    :available-locales="['lt', 'en']"
    :missing-locale-counts
    @update:locale="activeLocale = $event"
    @submit="submit"
  >
    <div class="space-y-5">
      <FormFieldWrapper
        id="template-category"
        :label="$t('surveys.fields.category')"
        :required="activeLocale === 'lt'"
        :hint="$t('surveys.helpers.category')"
        :error="formErrors[`category.${activeLocale}`] ?? formErrors.category"
      >
        <Input
          id="template-category"
          v-model="form.category[activeLocale]"
          variant="surface"
          data-testid="template-category-input"
        />
        <OtherLocaleText :value="form.category" :locale="activeLocale" />
      </FormFieldWrapper>

      <SurveyQuestionFields
        v-model="questionDraft"
        :locale="activeLocale"
        :question-types
        :scales
        :errors="formErrors"
        id-prefix="template"
      />
    </div>

    <template #aside>
      <FormPanel :title="$t('surveys.sections.availability')" :icon="SlidersHorizontal">
        <FormFieldWrapper
          id="template-tenant"
          :label="$t('surveys.fields.tenant')"
          :required="!canShareGlobally"
          :hint="canShareGlobally ? $t('surveys.helpers.global_template') : undefined"
          :error="formErrors.tenant_id"
        >
          <NativeSelect
            id="template-tenant"
            v-model="tenantModel"
            :options="tenantOptions"
            :placeholder="canShareGlobally ? $t('surveys.all_tenants') : $t('forms.placeholders.select_tenant')"
            :placeholder-selectable="canShareGlobally"
            placeholder-value=""
            :error="Boolean(formErrors.tenant_id)"
            data-testid="template-tenant-select"
          />
        </FormFieldWrapper>

        <FormFieldWrapper
          id="template-order"
          :label="$t('surveys.fields.order')"
          :error="formErrors.order"
        >
          <Input
            id="template-order"
            v-model.number="form.order"
            type="number"
            min="0"
            variant="surface"
          />
        </FormFieldWrapper>
      </FormPanel>

      <FormPanel :title="$t('surveys.fields.status')" :icon="CheckCircle2" flush>
        <FormToggleRow
          v-model="form.is_active"
          :label="$t('surveys.fields.is_active')"
          :hint="$t('surveys.helpers.template_active')"
        />
      </FormPanel>
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm, type InertiaForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { CheckCircle2, SlidersHorizontal } from '@lucide/vue';
import { computed, ref } from 'vue';

import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormPanel, FormToggleRow } from '@/Components/Patterns';
import {
  emptyLocalizedText,
  missingTemplateTexts,
  OtherLocaleText,
  SurveyQuestionFields,
  type AnswerOption,
  type LocalizedText,
  type QuestionDraft,
  type QuestionTypeOption,
  type SurveyLocale,
  type SurveyScaleOptions,
  type TemplateEdit,
  type TenantOption,
} from '@/Components/Surveys';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { SurveyQuestionType } from '@/Types/enums';

import FormFieldWrapper from './FormFieldWrapper.vue';
import { pickDefaultTenantId } from './TenantSelectField.vue';

export interface TemplateFormData {
  tenant_id: number | null;
  title: string;
  type: SurveyQuestionType;
  category: LocalizedText;
  question: LocalizedText;
  help: LocalizedText;
  options: AnswerOption[];
  rows: AnswerOption[];
  has_other: boolean;
  number_min: number | null;
  number_max: number | null;
  is_integer: boolean;
  is_required: boolean;
  is_active: boolean;
  order: number;
}

const props = withDefaults(defineProps<{
  template?: Partial<TemplateEdit>;
  assignableTenants: TenantOption[];
  questionTypes: QuestionTypeOption[];
  scales: SurveyScaleOptions;
  canShareGlobally: boolean;
}>(), {
  template: undefined,
});

const emit = defineEmits<(event: 'submit:form', form: InertiaForm<TemplateFormData>) => void>();

const isEditing = computed(() => Boolean(props.template?.id));
const activeLocale = ref<SurveyLocale>('lt');

const defaultTenantId = (): number | null => {
  if (props.template && 'tenant_id' in props.template) {
    return props.template.tenant_id ?? null;
  }
  return props.canShareGlobally ? null : pickDefaultTenantId(props.assignableTenants);
};

const form = useForm<TemplateFormData>({
  tenant_id: defaultTenantId(),
  title: props.template?.title ?? 'K1',
  type: props.template?.type ?? props.questionTypes[0]?.value ?? SurveyQuestionType.ShortText,
  category: emptyLocalizedText(props.template?.category),
  question: emptyLocalizedText(props.template?.question),
  help: emptyLocalizedText(props.template?.help),
  options: (props.template?.options ?? []).map(option => ({
    code: option.code ?? '',
    label: emptyLocalizedText(option.label),
  })),
  rows: (props.template?.rows ?? []).map(row => ({
    code: row.code ?? '',
    label: emptyLocalizedText(row.label),
  })),
  has_other: props.template?.has_other ?? false,
  number_min: props.template?.number_min ?? null,
  number_max: props.template?.number_max ?? null,
  is_integer: props.template?.is_integer ?? false,
  is_required: props.template?.is_required ?? false,
  is_active: props.template?.is_active ?? true,
  order: props.template?.order ?? 0,
});

const formErrors = computed(() => form.errors as Record<string, string>);

const questionDraft = computed<QuestionDraft>({
  get: () => form,
  set: (next) => {
    form.title = next.title;
    form.type = next.type;
    form.question = next.question;
    form.help = next.help;
    form.options = next.options;
    form.rows = next.rows;
    form.has_other = next.has_other;
    form.number_min = next.number_min;
    form.number_max = next.number_max;
    form.is_integer = next.is_integer;
    form.is_required = next.is_required;
  },
});

const tenantOptions = computed(() =>
  props.assignableTenants.map(tenant => ({ value: tenant.id, label: tenant.shortname })),
);

const tenantModel = computed<string | number>({
  get: () => form.tenant_id ?? '',
  set: (value) => {
    form.tenant_id = value === '' ? null : Number(value);
  },
});

const typeInfo = computed(() =>
  props.questionTypes.find(type => type.value === form.type) ?? {
    hasOptions: false,
    hasRows: false,
    allowsOther: false,
    isNumber: form.type === SurveyQuestionType.Number,
  },
);

const pageTitle = computed(() =>
  form.question[activeLocale.value].trim()
  || form.question.lt.trim()
  || (isEditing.value ? (props.template?.title ?? $t('surveys.question_bank')) : $t('surveys.new_template')),
);

const barTitle = computed(() =>
  isEditing.value
    ? (props.template?.question?.lt || props.template?.title || $t('surveys.question_bank'))
    : $t('surveys.new_template'),
);

const missingLocaleCounts = computed(() => ({
  lt: missingTemplateTexts(form, 'lt', typeInfo.value),
  en: missingTemplateTexts(form, 'en', typeInfo.value),
}));

const fieldIds = {
  'category.lt': 'template-category',
  'category.en': 'template-category',
  'question.lt': 'template-question',
  'question.en': 'template-question',
  'type': 'template-type',
  'help.lt': 'template-help',
  'help.en': 'template-help',
  'number_min': 'template-number-min',
  'number_max': 'template-number-max',
  'title': 'template-title',
  'tenant_id': 'template-tenant',
  'order': 'template-order',
};

function submit(): void {
  form.transform(data => ({
    ...data,
    options: typeInfo.value.hasOptions ? data.options : null,
    rows: typeInfo.value.hasRows ? data.rows : null,
    has_other: Boolean(typeInfo.value.allowsOther && data.has_other),
    number_min: typeInfo.value.isNumber ? data.number_min : null,
    number_max: typeInfo.value.isNumber ? data.number_max : null,
    is_integer: Boolean(typeInfo.value.isNumber && data.is_integer),
  }));
  emit('submit:form', form);
}
</script>
