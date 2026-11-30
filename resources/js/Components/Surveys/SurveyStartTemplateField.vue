<template>
  <div class="space-y-2.5" data-testid="start-from-template-section">
    <FormFieldWrapper
      id="survey-template"
      :label="$t('surveys.template.start_from_template')"
      :error
    >
      <NativeSelect
        id="survey-template"
        :model-value="modelValue ?? ''"
        :options="selectOptions"
        :placeholder="$t('surveys.template.blank_survey')"
        placeholder-selectable
        placeholder-value=""
        :disabled="loadingChoices"
        :error="Boolean(error)"
        data-testid="survey-template-select"
        @update:model-value="onSelectChange"
      />
    </FormFieldWrapper>

    <p
      v-if="clearedNotice"
      role="status"
      class="text-xs text-muted-foreground"
      data-testid="template-cleared-notice"
    >
      {{ $t('surveys.template.unavailable_cleared') }}
    </p>

    <p
      v-if="loadError"
      role="alert"
      class="text-xs text-destructive"
      data-testid="template-load-error"
    >
      {{ loadError }}
    </p>

    <p
      v-if="copySummary"
      class="text-xs text-muted-foreground"
      data-testid="template-copy-summary"
    >
      {{ copySummary }}
    </p>

    <div
      v-if="hasPrefillConflict"
      role="status"
      class="flex flex-wrap items-center justify-between gap-2 border-l-2 border-status-attention bg-status-attention-surface px-3 py-2.5 text-xs text-foreground"
      data-testid="template-prefill-confirm"
    >
      <span>{{ $t('surveys.template.prefill_conflict') }}</span>
      <div class="flex flex-wrap items-center gap-2">
        <Button
          type="button"
          variant="ghost"
          size="sm"
          voice="sentence"
          data-testid="keep-my-settings"
          @click="emit('keep-mine')"
        >
          {{ $t('surveys.template.keep_mine') }}
        </Button>
        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          data-testid="apply-template-settings"
          @click="emit('use-template')"
        >
          {{ $t('surveys.template.use_template_values') }}
        </Button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { Button } from '@/Components/ui/button';
import { NativeSelect } from '@/Components/ui/native-select';
import { apiRequest } from '@/Composables/useApi';

import type { SurveyTemplateChoice, SurveyTemplateVersionPayload, SurveyTreeSettings } from './types';

const modelValue = defineModel<string | null>({ required: true });

const props = defineProps<{
  tenantId: number | null;
  error?: string;
  hasPrefillConflict: boolean;
}>();

const emit = defineEmits<{
  'loaded': [settings: SurveyTreeSettings | null];
  'cleared': [];
  'keep-mine': [];
  'use-template': [];
}>();

const choices = ref<SurveyTemplateChoice[]>([]);
const loadingChoices = ref(false);
const clearedNotice = ref(false);
const loadError = ref<string | null>(null);
const copySummary = ref<string | null>(null);
let choicesSeq = 0;
let versionSeq = 0;

const selectOptions = computed(() =>
  choices.value.map(choice => ({
    value: choice.version_id,
    label: choice.category ? `${choice.name} (${choice.category})` : choice.name,
  })),
);

async function loadChoices(tenantId: number | null): Promise<void> {
  const token = ++choicesSeq;
  loadingChoices.value = true;
  loadError.value = null;

  const params: Record<string, string | number> = { kind: 'survey' };
  if (tenantId !== null) {
    params.tenant_id = tenantId;
  }

  const result = await apiRequest<SurveyTemplateChoice[]>(
    route('api.v1.admin.surveyTemplates.choices', params),
  );
  if (token !== choicesSeq) {
    return;
  }
  loadingChoices.value = false;

  if (!result.ok || !Array.isArray(result.data)) {
    choices.value = [];
    loadError.value = result.message ?? $t('surveys.template.picker_load_error');
    return;
  }

  choices.value = result.data;

  if (modelValue.value && !result.data.some(choice => choice.version_id === modelValue.value)) {
    modelValue.value = null;
    copySummary.value = null;
    clearedNotice.value = true;
    emit('cleared');
  }
}

watch(() => props.tenantId, (tenantId) => {
  void loadChoices(tenantId);
}, { immediate: true });

async function onSelectChange(raw: string | number | null | undefined): Promise<void> {
  const versionId = raw ? String(raw) : null;
  clearedNotice.value = false;
  loadError.value = null;
  modelValue.value = versionId;

  if (!versionId) {
    copySummary.value = null;
    emit('cleared');
    return;
  }

  const choice = choices.value.find(item => item.version_id === versionId);
  if (!choice) {
    copySummary.value = null;
    return;
  }

  const token = ++versionSeq;
  const result = await apiRequest<SurveyTemplateVersionPayload>(
    route('api.v1.admin.surveyTemplates.versions.show', {
      surveyTemplate: choice.id,
      version: choice.version_id,
    }),
  );
  if (token !== versionSeq || modelValue.value !== versionId) {
    return;
  }

  if (!result.ok || !result.data) {
    copySummary.value = null;
    loadError.value = result.message ?? $t('surveys.template.picker_pick_error');
    return;
  }

  const sectionsCount = result.data.tree.sections.length;
  const questionsCount = result.data.tree.sections.reduce((sum, sec) => sum + sec.questions.length, 0);
  copySummary.value = $t('surveys.template.will_copy', {
    sections: $tChoice('surveys.template.section_count', sectionsCount, { count: String(sectionsCount) }),
    questions: $tChoice('surveys.template.question_count', questionsCount, { count: String(questionsCount) }),
  });

  emit('loaded', result.data.tree.settings ?? null);
}
</script>
