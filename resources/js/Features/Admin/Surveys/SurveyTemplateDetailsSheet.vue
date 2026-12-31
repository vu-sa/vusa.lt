<template>
  <SheetForm
    v-model:open="open"
    v-model:locale="activeLocale"
    :available-locales="LOCALES"
    :missing-locale-counts
    :title="$t('surveys.template.details_sheet_title')"
    :created-at="template.created_at"
    :updated-at="template.updated_at"
    :processing="form.processing"
    :dirty="form.isDirty"
    required-note
    initial-focus="template-details-name"
    @submit="submit"
  >
    <FormFieldWrapper
      id="template-details-name"
      :label="$t('forms.fields.title')"
      :required="activeLocale === 'lt'"
      :error="form.errors[`name.${activeLocale}`] ?? form.errors.name"
    >
      <Input
        id="template-details-name"
        :model-value="form.name[activeLocale]"
        @update:model-value="form.name[activeLocale] = String($event)"
        :placeholder="FIELD_EXAMPLES.surveyTemplate[activeLocale]"
        data-testid="template-details-name"
      />
      <OtherLocaleText :value="form.name" :locale="activeLocale" />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="template-details-category"
      :label="$t('reservations.resource.category')"
      :hint="$t('surveys.helpers.category')"
      :error="form.errors[`category.${activeLocale}`] ?? form.errors.category"
    >
      <Input
        id="template-details-category"
        :model-value="form.category[activeLocale]"
        @update:model-value="form.category[activeLocale] = String($event)"
        :placeholder="FIELD_EXAMPLES.surveyTemplateCategory[activeLocale]"
        data-testid="template-details-category"
      />
      <OtherLocaleText :value="form.category" :locale="activeLocale" />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="template-details-tenant"
      :label="$t('forms.fields.tenant')"
      :required="!canShareGlobally"
      :hint="canShareGlobally ? $t('surveys.template.shared_hint') : undefined"
      :error="form.errors.tenant_id"
    >
      <NativeSelect
        id="template-details-tenant"
        :model-value="form.tenant_id !== null ? String(form.tenant_id) : ''"
        :options="tenantOptions"
        :placeholder="
          canShareGlobally ? $t('surveys.template.shared') : $t('forms.placeholders.select_tenant')
        "
        :placeholder-selectable="canShareGlobally"
        placeholder-value=""
        :error="Boolean(form.errors.tenant_id)"
        data-testid="template-details-tenant"
        @update:model-value="onTenantChange"
      />
    </FormFieldWrapper>

    <FormCheckboxRow
      v-model="form.is_active"
      :label="$t('navigation.builder.active')"
      :hint="$t('surveys.helpers.template_active')"
      class="border-t border-border px-0 pt-3"
      data-testid="template-details-active"
    />
  </SheetForm>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { FormCheckboxRow, SheetForm } from '@/Components/Patterns';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';

import OtherLocaleText from './OtherLocaleText.vue';
import { emptyLocalizedText } from './questionCodes';
import type { LocalizedText, SurveyLocale, SurveyTemplateMeta, TenantOption } from './types';

const LOCALES: SurveyLocale[] = ['lt', 'en'];

const open = defineModel<boolean>('open', { required: true });

const props = defineProps<{
  template: SurveyTemplateMeta;
  assignableTenants: TenantOption[];
  canShareGlobally: boolean;
}>();

const activeLocale = ref<SurveyLocale>('lt');

interface DetailsFormData {
  tenant_id: number | null;
  name: LocalizedText;
  category: LocalizedText;
  is_active: boolean;
}

const form = useForm<DetailsFormData>({
  tenant_id: props.template.tenant_id,
  name: emptyLocalizedText(props.template.name),
  category: emptyLocalizedText(props.template.category),
  is_active: props.template.is_active,
});

watch(open, (isOpen) => {
  if (!isOpen) {
    return;
  }
  form.defaults({
    tenant_id: props.template.tenant_id,
    name: emptyLocalizedText(props.template.name),
    category: emptyLocalizedText(props.template.category),
    is_active: props.template.is_active,
  });
  form.reset();
  form.clearErrors();
});

const tenantOptions = computed(() =>
  props.assignableTenants.map((tenant) => ({
    value: String(tenant.id),
    label: tenant.shortname,
  })),
);

const missingLocaleCounts = computed(() => ({
  lt: form.name.lt.trim() === '' ? 1 : 0,
  en: form.name.en.trim() === '' ? 1 : 0,
}));

function onTenantChange(value: string | number | null | undefined): void {
  if (value === '' || value === null || value === undefined) {
    form.tenant_id = null;
    return;
  }
  const num = Number(value);
  form.tenant_id = Number.isFinite(num) ? num : null;
}

function submit(): void {
  form.patch(route('surveyTemplates.update', props.template.id), {
    preserveScroll: true,
    onSuccess: () => {
      open.value = false;
    },
  });
}
</script>
