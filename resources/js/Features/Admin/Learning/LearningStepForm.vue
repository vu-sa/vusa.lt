<template>
  <FormPage
    :title="pageTitle"
    :bar-title
    :entity-type="ModelEnum.LEARNING_STEP"
    required-note
    :back-href
    :back-label="$t('learning.pages.library')"
    :dirty="form.isDirty"
    :processing="form.processing"
    :errors="form.errors"
    :field-ids
    :mode="isEdit ? 'edit' : 'create'"
    :locale="activeLocale"
    :available-locales="['lt', 'en']"
    :missing-locale-counts
    :activity-subject="step ? { type: 'learningStep', id: step.id } : undefined"
    @update:locale="activeLocale = $event"
    @submit="submit"
  >
    <template v-if="isSystem">
      <FormFieldWrapper
        id="system-title"
        :label="$t('learning_library.fields.title')"
        :hint="$t('learning_library.sections.system_description')"
      >
        <p data-testid="system-step-title" class="text-sm font-medium text-foreground">
          {{ systemTitle }}
        </p>
      </FormFieldWrapper>
    </template>

    <template v-else>
      <FormFieldWrapper
        id="step-title"
        :label="$t('learning_library.fields.title')"
        :hint="$t('learning_library.fields.title_hint')"
        :error="form.errors[`title.${activeLocale}`] || form.errors.title"
        :required="activeLocale === 'lt'"
      >
        <Input
          id="step-title"
          v-model="form.title[activeLocale]"
          :placeholder="FIELD_EXAMPLES.learningStep[activeLocale]"
          data-testid="step-title"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="step-description"
        :label="$t('learning_library.fields.description')"
        :hint="$t('learning_library.fields.description_hint')"
        :error="form.errors[`description.${activeLocale}`] || form.errors.description"
      >
        <TiptapEditor
          :key="activeLocale"
          v-model="form.description[activeLocale]"
          :lang="activeLocale"
          tools="description"
          html
          :extensions="[createWikiLinkExtension()]"
          data-testid="step-description"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="step-place"
        :label="$t('learning_library.fields.place')"
        :error="form.errors.kind || form.errors.area"
        required
      >
        <FormSegmentedControl
          v-model="place"
          :options="placeOptions"
          stack-when-narrow
          :label="$t('learning_library.fields.place')"
          test-id-prefix="step-place"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        v-if="form.kind === LearningStepKind.Action"
        id="step-action-label"
        :label="$t('learning_library.fields.action')"
        :hint="$t('learning_library.fields.action_hint')"
        :error="
          form.errors[`action_label.${activeLocale}`] || form.errors[`action_url.${activeLocale}`]
        "
      >
        <div class="grid gap-2 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
          <Input
            id="step-action-label"
            v-model="form.action_label[activeLocale]"
            maxlength="60"
            :aria-label="$t('learning_library.fields.action_label')"
            :placeholder="FIELD_EXAMPLES.action[activeLocale]"
            data-testid="step-action-label"
          />
          <Input
            id="step-action-url"
            v-model="form.action_url[activeLocale]"
            inputmode="url"
            :aria-label="$t('learning_library.fields.action_url')"
            placeholder="/mano/…"
            data-testid="step-action-url"
          />
        </div>
      </FormFieldWrapper>
    </template>

    <LearningAudienceList
      v-model="form.audiences"
      :kind="form.kind"
      :has-stage
      :is-system
      :errors="form.errors"
      :audience-types
      :can-target-everywhere
      :tenants
      :institution-types
      :duty-types
      :responsibilities
    />

    <template #aside>
      <FormPanel :title="$t('learning_library.sections.visibility')" :icon="Eye" flush>
        <FormCheckboxRow
          id="step-is-active"
          v-model="form.is_active"
          :label="$t('learning_library.fields.is_active')"
          :hint="$t('learning_library.fields.is_active_hint')"
          data-testid="step-is-active"
        />
      </FormPanel>
    </template>

    <template v-if="isEdit && !isSystem && canDelete" #danger-zone>
      <Button
        type="button"
        variant="destructive"
        voice="sentence"
        data-testid="delete-learning-step"
        @click="deleteDialogOpen = true"
      >
        <Trash2 class="size-4" aria-hidden="true" />
        {{ $t('learning_library.delete.action') }}
      </Button>
    </template>
  </FormPage>

  <ConfirmDialog
    v-if="isEdit && !isSystem && canDelete"
    v-model:open="deleteDialogOpen"
    v-bind="deleteDialog(barTitle, { entity: 'learningStep', irreversible: true })"
    @confirm="destroyStep"
  />
</template>

<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Eye, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import {
  ConfirmDialog,
  FormCheckboxRow,
  FormPanel,
  FormSegmentedControl,
  type FormSegmentOption,
} from '@/Components/Patterns';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';
import { createWikiLinkExtension } from '@/Features/Admin/Knowledge/wikiLinkExtension';
import {
  LearningAudienceType,
  LearningStage,
  LearningStepArea,
  LearningStepKind,
  ModelEnum,
} from '@/Types/enums';
import type {
  LearningStepEditData,
  LearningTenantOption,
  LearningTypeOption,
} from '@/Types/learning';
import { deleteDialog } from '@/Utils/deleteDialog';
import { entityText } from '@/Utils/entityText';

import { hasRichText } from './composables/hasRichText';
import LearningAudienceList from './LearningAudienceList.vue';
import type { LearningAudienceDraft } from './types';

type LocaleKey = 'lt' | 'en';

interface LearningStepFormState {
  kind: LearningStepKind;
  area: LearningStepArea;
  audiences: LearningAudienceDraft[];
  title: { lt: string; en: string };
  description: { lt: string; en: string };
  action_label: { lt: string; en: string };
  action_url: { lt: string; en: string };
  is_active: boolean;
}

const props = withDefaults(
  defineProps<{
    step?: LearningStepEditData | null;
    audienceTypes?: LearningAudienceType[];
    canTargetEverywhere?: boolean;
    tenants?: LearningTenantOption[];
    institutionTypes?: LearningTypeOption[];
    dutyTypes?: LearningTypeOption[];
    responsibilities?: { id: string; title: string }[];
    canDelete?: boolean;
  }>(),
  {
    step: null,
    audienceTypes: () =>
      Object.values(LearningAudienceType).filter((type) => type !== LearningAudienceType.Purpose),
    canTargetEverywhere: false,
    tenants: () => [],
    institutionTypes: () => [],
    dutyTypes: () => [],
    responsibilities: () => [],
    canDelete: false,
  },
);

const activeLocale = ref<LocaleKey>('lt');
const isEdit = computed(() => Boolean(props.step?.id));
const isSystem = computed(() => Boolean(props.step?.is_system));
const backHref = computed(() =>
  props.step?.id ? route('learningSteps.show', props.step.id) : route('learningSteps.index'),
);
const deleteDialogOpen = ref(false);

const form = useForm<LearningStepFormState>({
  kind: props.step?.kind ?? LearningStepKind.Action,
  area: props.step?.area ?? LearningStepArea.Representation,
  audiences: props.step?.audiences.map((audience) => ({ ...audience })) ?? [],
  title: { lt: props.step?.title?.lt ?? '', en: props.step?.title?.en ?? '' },
  description: { lt: props.step?.description?.lt ?? '', en: props.step?.description?.en ?? '' },
  action_label: { lt: props.step?.action_label?.lt ?? '', en: props.step?.action_label?.en ?? '' },
  action_url: { lt: props.step?.action_url?.lt ?? '', en: props.step?.action_url?.en ?? '' },
  is_active: props.step?.is_active ?? true,
});

const fieldIds: Record<string, string> = {
  title: 'step-title',
  'title.lt': 'step-title',
  'title.en': 'step-title',
  description: 'step-description',
  'description.lt': 'step-description',
  'description.en': 'step-description',
  kind: 'step-place',
  area: 'step-place',
  'action_label.lt': 'step-action-label',
  'action_label.en': 'step-action-label',
  'action_url.lt': 'step-action-url',
  'action_url.en': 'step-action-url',
  audiences: 'step-audiences',
};

const missingLocaleCounts = computed<Record<LocaleKey, number>>(() => {
  if (isSystem.value) {
    return { lt: 0, en: 0 };
  }
  return {
    lt: form.title.lt.trim() === '' ? 1 : 0,
    en:
      (form.title.en.trim() === '' ? 1 : 0) +
      (hasRichText(form.description.lt) && !hasRichText(form.description.en) ? 1 : 0),
  };
});

const systemTitle = computed(() =>
  props.step?.key ? $t(`learning.system_steps.${props.step.key}.title`) : '',
);

const pageTitle = computed(() => {
  if (isSystem.value) {
    return systemTitle.value || entityText('edit', 'learningStep');
  }
  const activeTitle =
    form.title[activeLocale.value].trim() || form.title.lt.trim() || form.title.en.trim();
  return activeTitle || entityText(isEdit.value ? 'edit' : 'new', 'learningStep');
});

const barTitle = computed(() => {
  if (isSystem.value) {
    return systemTitle.value || entityText('edit', 'learningStep');
  }
  return isEdit.value
    ? props.step?.title?.lt || props.step?.title?.en || entityText('edit', 'learningStep')
    : entityText('new', 'learningStep');
});

type StepPlace = 'stages' | 'setup' | 'meeting_prep';

/** One question for the author: where on the path the step shows. */
const placeOptions = computed<FormSegmentOption<StepPlace>[]>(() => [
  { value: 'stages', label: $t('learning_library.places.stages') },
  { value: 'setup', label: $t('learning_library.places.setup') },
  { value: 'meeting_prep', label: $t('learning_library.places.meeting_prep') },
]);
const place = computed<StepPlace>({
  get: () => {
    if (form.kind === LearningStepKind.MeetingPrep) return 'meeting_prep';
    return form.area === LearningStepArea.Platform ? 'setup' : 'stages';
  },
  set: (value) => {
    form.kind = value === 'meeting_prep' ? LearningStepKind.MeetingPrep : LearningStepKind.Action;
    form.area = value === 'setup' ? LearningStepArea.Platform : LearningStepArea.Representation;
    if (value === 'stages') {
      for (const audience of form.audiences) audience.stage ??= LearningStage.BeforeStart;
    }
  },
});
const hasStage = computed(() => place.value === 'stages');

function buildPayload(data: LearningStepFormState): Record<string, unknown> {
  if (isSystem.value) {
    return {
      audiences: data.audiences.map(({ id, stage, order }) => ({ id, stage, order })),
      is_active: data.is_active,
    };
  }

  return {
    kind: data.kind,
    ...(data.kind === LearningStepKind.Action ? { area: data.area } : {}),
    audiences: data.audiences.map(({ label, stage, ...audience }) => ({
      ...audience,
      stage: data.kind === LearningStepKind.Action ? (stage ?? LearningStage.BeforeStart) : null,
    })),
    title: data.title,
    description: data.description,
    action_label: { lt: data.action_label.lt.trim(), en: data.action_label.en.trim() },
    action_url: { lt: data.action_url.lt.trim(), en: data.action_url.en.trim() },
    is_active: data.is_active,
  };
}

function submit(): void {
  form.transform((data) => buildPayload(data));
  form.defaults();
  const options = { preserveScroll: true, onSuccess: () => form.defaults() };
  if (props.step?.id) {
    form.put(route('learningSteps.update', props.step.id), options);
  } else {
    form.post(route('learningSteps.store'), options);
  }
}

function destroyStep(): void {
  if (!props.step?.id) {
    return;
  }
  deleteDialogOpen.value = false;
  router.delete(route('learningSteps.destroy', props.step.id));
}
</script>
