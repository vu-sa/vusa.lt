<template>
  <FormPage
    :title="pageTitle"
    :bar-title="$t('surveys.actions.new_template')"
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
      <div
        id="template-kind"
        role="radiogroup"
        :aria-label="$t('surveys.fields.kind')"
        class="grid gap-3 sm:grid-cols-3"
        data-testid="template-kind-choices"
      >
        <button
          v-for="option in kindChoices"
          :key="option.value"
          type="button"
          role="radio"
          :aria-checked="form.kind === option.value"
          :class="[
            'flex min-h-11 flex-col items-start gap-1 rounded-md border p-3.5 text-left transition-colors',
            'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
            form.kind === option.value
              ? 'border-brand bg-brand/5 text-foreground'
              : 'border-border bg-background text-foreground hover:border-foreground/30',
          ]"
          :data-testid="`template-kind-${option.value}`"
          @click="form.kind = option.value"
        >
          <span class="text-sm font-semibold">
            {{ option.title }}
          </span>
          <span class="text-xs leading-relaxed text-muted-foreground">
            {{ option.description }}
          </span>
        </button>
      </div>
    </FormFieldWrapper>

    <FormFieldWrapper
      id="template-name"
      :label="$t('surveys.fields.name')"
      :required="activeLocale === 'lt'"
      :error="form.errors[`name.${activeLocale}`] ?? form.errors.name"
    >
      <Input
        id="template-name"
        v-model="form.name[activeLocale]"
        variant="surface"
        data-testid="template-name-input"
      />
      <OtherLocaleText :value="form.name" :locale="activeLocale" />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="template-category"
      :label="$t('surveys.fields.category')"
      :hint="$t('surveys.helpers.category')"
      :error="form.errors[`category.${activeLocale}`] ?? form.errors.category"
    >
      <Input
        id="template-category"
        v-model="form.category[activeLocale]"
        variant="surface"
        data-testid="template-category-input"
      />
      <OtherLocaleText :value="form.category" :locale="activeLocale" />
    </FormFieldWrapper>

    <template #aside>
      <FormPanel :title="$t('surveys.sections.settings')" :icon="SlidersHorizontal">
        <FormFieldWrapper
          id="template-tenant"
          :label="$t('surveys.fields.tenant')"
          :required="!canShareGlobally"
          :hint="canShareGlobally ? $t('surveys.template.shared_hint') : undefined"
          :error="form.errors.tenant_id"
        >
          <NativeSelect
            id="template-tenant"
            :model-value="form.tenant_id !== null ? String(form.tenant_id) : ''"
            :options="tenantOptions"
            :placeholder="canShareGlobally ? $t('surveys.template.shared') : $t('forms.placeholders.select_tenant')"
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
import { trans as $t } from 'laravel-vue-i18n';
import { SlidersHorizontal } from '@lucide/vue';
import { computed, ref } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { pickDefaultTenantId } from '@/Components/AdminForms/TenantSelectField.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormPanel } from '@/Components/Patterns';
import {
  emptyLocalizedText,
  OtherLocaleText,
  type LocalizedText,
  type SurveyLocale,
  type SurveyTemplateKind,
  type SurveyTemplateKindOption,
  type TenantOption,
} from '@/Components/Surveys';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { ModelEnum } from '@/Types/enums';

const LOCALES: SurveyLocale[] = ['lt', 'en'];

const props = defineProps<{
  assignableTenants: TenantOption[];
  kinds: SurveyTemplateKindOption[];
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
  (['question', 'section', 'survey'] as SurveyTemplateKind[]).map(kind => ({
    value: kind,
    title: $t(`surveys.template.kind_choice.${kind}`),
    description: $t(`surveys.template.kind_description.${kind}`),
  })),
);

const tenantOptions = computed(() =>
  props.assignableTenants.map(tenant => ({
    value: String(tenant.id),
    label: tenant.shortname,
  })),
);

const pageTitle = computed(() =>
  form.name[activeLocale.value].trim()
  || form.name.lt.trim()
  || $t('surveys.actions.new_template'),
);

const missingLocaleCounts = computed(() => ({
  lt: form.name.lt.trim() === '' ? 1 : 0,
  en: form.name.en.trim() === '' ? 1 : 0,
}));

const fieldIds = {
  'kind': 'template-kind',
  'name.lt': 'template-name',
  'name.en': 'template-name',
  'category.lt': 'template-category',
  'category.en': 'template-category',
  'tenant_id': 'template-tenant',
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
