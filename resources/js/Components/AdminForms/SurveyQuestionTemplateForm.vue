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
    <SurveyQuestionFields
      v-model="questionDraft"
      :locale="activeLocale"
      :question-types
      :errors="formErrors"
      id-prefix="template"
    />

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
  SurveyQuestionFields,
  type AnswerOption,
  type LocalizedText,
  type QuestionDraft,
  type QuestionTypeOption,
  type SurveyLocale,
  type TemplateEdit,
  type TenantOption,
  missingTexts,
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
  group_name: LocalizedText;
  question: LocalizedText;
  help: LocalizedText;
  options: AnswerOption[];
  is_required: boolean;
  is_active: boolean;
  order: number;
}

const props = withDefaults(defineProps<{
  template?: Partial<TemplateEdit>;
  assignableTenants: TenantOption[];
  questionTypes: QuestionTypeOption[];
  canShareGlobally: boolean;
}>(), {
  template: undefined,
});

const emit = defineEmits<{
  (event: 'submit:form', form: InertiaForm<TemplateFormData>): void;
}>();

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
  title: props.template?.title ?? 'Q1',
  type: props.template?.type ?? props.questionTypes[0]?.value ?? SurveyQuestionType.ShortText,
  group_name: props.template?.group_name
    ? emptyLocalizedText(props.template.group_name)
    : { lt: 'Klausimai', en: 'Questions' },
  question: emptyLocalizedText(props.template?.question),
  help: emptyLocalizedText(props.template?.help),
  options: (props.template?.options ?? []).map(option => ({
    code: option.code ?? '',
    label: emptyLocalizedText(option.label),
  })),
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
    form.group_name = next.group_name;
    form.question = next.question;
    form.help = next.help;
    form.options = next.options;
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

const typeHasOptions = computed(() =>
  props.questionTypes.find(type => type.value === form.type)?.hasOptions ?? false,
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

const missingLocaleCounts = computed(() => {
  const count = (locale: SurveyLocale) => missingTexts(form, locale, typeHasOptions.value) + Number(form.group_name[locale].trim() === '');

  return { lt: count('lt'), en: count('en') };
});

const fieldIds = {
  'question.lt': 'template-question',
  'question.en': 'template-question',
  'type': 'template-type',
  'help.lt': 'template-help',
  'help.en': 'template-help',
  'group_name.lt': 'template-group',
  'group_name.en': 'template-group',
  'title': 'template-title',
  'tenant_id': 'template-tenant',
  'order': 'template-order',
};

function submit(): void {
  form.transform(data => ({
    ...data,
    options: typeHasOptions.value ? data.options : null,
  }));
  emit('submit:form', form);
}
</script>
