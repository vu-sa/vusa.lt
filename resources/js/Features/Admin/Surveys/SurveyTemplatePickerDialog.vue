<template>
  <Dialog v-model:open="open">
    <DialogContent
      class="max-h-[calc(100dvh-2rem)] max-w-lg overflow-y-auto"
      data-testid="template-picker-dialog"
    >
      <DialogHeader>
        <DialogTitle>{{ entityText('choose', 'surveyTemplate') }}</DialogTitle>
        <DialogDescription>{{
          $t('surveys.editor.template_dialog_description')
        }}</DialogDescription>
      </DialogHeader>

      <div class="space-y-3">
        <SegmentedToggle
          v-if="allowedKinds.length > 1"
          v-model="activeKind"
          size="md"
          voice="sentence"
          :options="kindOptions"
          :label="$t('surveys.fields.kind')"
          data-testid="picker-kind"
        />

        <div class="relative">
          <Search
            class="pointer-events-none absolute top-1/2 left-3 z-1 size-4 -translate-y-1/2 text-muted-foreground"
            aria-hidden="true"
          />
          <Input
            :model-value="search"
            @update:model-value="search = String($event)"
            class="pl-9"
            :aria-label="entityText('search', 'surveyTemplate')"
            :placeholder="entityText('search', 'surveyTemplate')"
            data-testid="template-picker-search"
          />
        </div>

        <RecordAlert
          v-if="pickError"
          tone="danger"
          role="alert"
          data-testid="template-picker-pick-error"
        >
          {{ pickError }}
        </RecordAlert>

        <div class="max-h-96 space-y-4 overflow-y-auto pr-1">
          <div v-if="loading" class="space-y-2 py-2" data-testid="template-picker-loading">
            <Skeleton v-for="n in 4" :key="n" class="h-12 w-full" />
          </div>

          <RecordAlert
            v-else-if="loadError"
            tone="danger"
            role="alert"
            data-testid="template-picker-error"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span>{{ loadError }}</span>
              <Button
                type="button"
                variant="outline"
                size="sm"
                voice="sentence"
                data-testid="template-picker-retry"
                @click="loadChoices"
              >
                {{ $t('common.try_again') }}
              </Button>
            </div>
          </RecordAlert>

          <div
            v-else-if="grouped.length === 0"
            class="space-y-2 py-8 text-center text-sm text-muted-foreground"
            data-testid="template-picker-empty"
          >
            <p>{{ entityText('not_found', 'surveyTemplate') }}</p>
            <Link
              :href="route('surveyTemplates.index')"
              class="inline-flex min-h-11 items-center text-sm font-medium u-link"
              data-testid="template-picker-manage-link"
            >
              {{ $t('surveys.template.picker_manage_link') }}
            </Link>
          </div>

          <div
            v-for="group in grouped"
            v-else
            :key="group.label"
            class="space-y-1"
            data-testid="template-category-group"
          >
            <p class="text-2xs u-caps text-muted-foreground">
              {{ group.label }}
            </p>
            <div class="divide-y divide-border border-y border-border">
              <button
                v-for="choice in group.items"
                :key="choice.id"
                type="button"
                :disabled="pickingVersionId !== null"
                class="flex min-h-11 w-full items-start justify-between gap-3 py-2.5 text-left transition-colors hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring disabled:opacity-50"
                :data-testid="`template-choice-${choice.id}`"
                @click="pick(choice)"
              >
                <span class="min-w-0 flex-1">
                  <span class="block text-sm font-medium text-foreground">
                    {{ choiceTitle(choice) }}
                  </span>
                  <span class="mt-0.5 block text-xs text-muted-foreground">
                    {{ choiceMeta(choice) }}
                  </span>
                </span>
                <Loader2
                  v-if="pickingVersionId === choice.version_id"
                  class="mt-0.5 size-4 shrink-0 animate-spin text-muted-foreground"
                  aria-hidden="true"
                />
                <Plus
                  v-else
                  class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                  aria-hidden="true"
                />
              </button>
            </div>
          </div>
        </div>
      </div>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Loader2, Plus, Search } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { RecordAlert } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { Skeleton } from '@/Components/ui/skeleton';
import { apiRequest } from '@/Composables/useApi';
import { entityText } from '@/Utils/entityText';

import type {
  QuestionTypeOption,
  SurveyLocale,
  SurveyTemplateChoice,
  SurveyTemplatePickerContext,
  SurveyTemplateVersionPayload,
} from './types';

type PickerKind = 'question' | 'section';

const open = defineModel<boolean>('open', { required: true });

const props = withDefaults(
  defineProps<{
    context?: SurveyTemplatePickerContext;
    allowedKinds: PickerKind[];
    initialKind?: PickerKind;
    questionTypes: QuestionTypeOption[];
    locale: SurveyLocale;
  }>(),
  {
    context: () => ({}),
  },
);

const emit = defineEmits<{
  select: [choice: SurveyTemplateChoice, version: SurveyTemplateVersionPayload];
}>();

const activeKind = ref<PickerKind>(props.initialKind ?? props.allowedKinds[0] ?? 'question');
const search = ref('');
const choices = ref<SurveyTemplateChoice[]>([]);
const loading = ref(false);
const loadError = ref<string | null>(null);
const pickError = ref<string | null>(null);
const pickingVersionId = ref<string | null>(null);
let fetchSequence = 0;

const typeLabelMap = computed(() =>
  Object.fromEntries(props.questionTypes.map((type) => [type.value, type.label])),
);

const kindOptions = computed(() =>
  props.allowedKinds.map((kind) => ({
    value: kind,
    label:
      kind === 'section' ? $t('surveys.template.picker_sections') : $t('surveys.tabs.questions'),
    testId: `picker-kind-${kind}`,
  })),
);

function buildChoicesUrl(kind: PickerKind): string {
  const params: Record<string, string | number> = { kind };
  if (props.context.surveyId) {
    params.survey_id = props.context.surveyId;
  } else if (props.context.tenantId !== null && props.context.tenantId !== undefined) {
    params.tenant_id = props.context.tenantId;
  }
  return route('api.v1.admin.surveyTemplates.choices', params);
}

let pickSequence = 0;

async function loadChoices(): Promise<void> {
  const token = ++fetchSequence;
  loading.value = true;
  loadError.value = null;
  pickError.value = null;

  const result = await apiRequest<SurveyTemplateChoice[]>(buildChoicesUrl(activeKind.value));
  if (token !== fetchSequence) {
    return;
  }
  loading.value = false;

  if (!result.ok || !Array.isArray(result.data)) {
    choices.value = [];
    loadError.value = result.message ?? $t('surveys.template.picker_load_error');
    return;
  }

  choices.value = result.data;
}

watch(
  open,
  (isOpen) => {
    if (!isOpen) {
      pickSequence += 1;
      search.value = '';
      pickError.value = null;
      pickingVersionId.value = null;
      return;
    }
    const preferred =
      props.initialKind && props.allowedKinds.includes(props.initialKind)
        ? props.initialKind
        : (props.allowedKinds[0] ?? 'question');
    if (activeKind.value !== preferred) {
      activeKind.value = preferred;
    } else {
      void loadChoices();
    }
  },
  { immediate: true },
);

watch(activeKind, () => {
  if (open.value) {
    void loadChoices();
  }
});

const grouped = computed(() => {
  const query = search.value.trim().toLowerCase();
  const filtered = query
    ? choices.value.filter(
        (choice) =>
          choice.name.toLowerCase().includes(query) ||
          (choice.category ?? '').toLowerCase().includes(query) ||
          (choice.question?.lt ?? '').toLowerCase().includes(query) ||
          (choice.question?.en ?? '').toLowerCase().includes(query),
      )
    : choices.value;

  const map = new Map<string, SurveyTemplateChoice[]>();
  const uncategorized = $t('surveys.editor.uncategorized');
  for (const item of filtered) {
    const label = item.category?.trim() || uncategorized;
    const list = map.get(label) ?? [];
    list.push(item);
    map.set(label, list);
  }

  return Array.from(map.entries())
    .sort(([a], [b]) => (a === uncategorized ? 1 : b === uncategorized ? -1 : a.localeCompare(b)))
    .map(([label, items]) => ({ label, items }));
});

function choiceTitle(choice: SurveyTemplateChoice): string {
  if (choice.kind === 'question') {
    return choice.question?.[props.locale]?.trim() || choice.question?.lt?.trim() || choice.name;
  }
  return choice.name;
}

function choiceMeta(choice: SurveyTemplateChoice): string {
  const parts: string[] = [];
  if (choice.kind === 'question') {
    if (choice.type) {
      parts.push(typeLabelMap.value[choice.type] ?? choice.type);
    }
    if (choice.name && choice.name !== choiceTitle(choice)) {
      parts.push(choice.name);
    }
  } else {
    parts.push(
      $tChoice('surveys.template.question_count', choice.question_count, {
        count: String(choice.question_count),
      }),
    );
  }
  parts.push($t('surveys.template.version_number', { number: String(choice.version_number) }));
  return parts.join(' · ');
}

async function pick(choice: SurveyTemplateChoice): Promise<void> {
  if (pickingVersionId.value !== null) {
    return;
  }
  pickingVersionId.value = choice.version_id;
  pickError.value = null;
  const token = pickSequence;

  const url = route('api.v1.admin.surveyTemplates.versions.show', {
    surveyTemplate: choice.id,
    version: choice.version_id,
  });
  const result = await apiRequest<SurveyTemplateVersionPayload>(url);

  // Closed meanwhile: the dialog may be open again for another section.
  if (token !== pickSequence) {
    return;
  }

  if (!result.ok || !result.data) {
    pickingVersionId.value = null;
    pickError.value = result.message ?? $t('surveys.template.picker_pick_error');
    return;
  }

  emit('select', choice, result.data);
  open.value = false;
  pickingVersionId.value = null;
}
</script>
