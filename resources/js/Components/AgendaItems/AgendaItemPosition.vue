<template>
  <OverviewSection :id variant="home" content-ruled :title :icon>
    <template #actions>
      <span v-if="audience" class="text-sm text-muted-foreground">{{ audience }}</span>
      <span v-if="editable && fields.length > 1" class="text-sm text-muted-foreground tabular-nums" data-testid="position-progress">{{ filledCount }} / {{ fields.length }}</span>
    </template>

    <p v-if="editable && reasoningExpected && !filledCount" class="border-l-2 border-status-attention pl-3 text-sm text-foreground" data-testid="position-reasoning-hint">
      {{ $t('agenda_templates.ui.reasoning_hint') }}
    </p>

    <div :class="ROW_LIST_PANEL_CLASS">
      <div v-for="field in shownFields" :key="field.key" class="space-y-2 p-4 sm:px-5" :data-field="field.key" :data-filled="Boolean(textOf(field)) || undefined">
        <div v-if="fields.length > 1 || openKey === field.key" :class="fields.length > 1 ? 'flex flex-wrap items-center justify-between gap-x-4 gap-y-1' : 'sr-only'">
          <label :id="`${id}-${field.key}-label`" :for="openKey === field.key ? inputId(field) : undefined" class="text-sm font-semibold text-foreground">{{ field.label }}</label>
          <span v-if="field.shared" class="flex items-center gap-1 text-xs text-muted-foreground" data-slot="position-shared">
            <Forward class="size-3.5" aria-hidden="true" />{{ $t('agenda_templates.ui.shared') }}
          </span>
        </div>

        <div v-if="openKey === field.key" class="space-y-2" @focusin="focused = true" @focusout="leave">
          <p v-if="field.help" :id="`${inputId(field)}-help`" class="max-w-prose text-sm text-muted-foreground">
            {{ field.help }}
          </p>
          <AgendaTemplateFieldInput
            :id="inputId(field)"
            v-model="draft"
            :field
            :error="errors[field.key]"
            :aria-describedby="field.help ? `${inputId(field)}-help` : undefined"
          />
          <p v-if="errors[field.key]" class="text-sm text-destructive" role="alert">
            {{ errors[field.key] }}
          </p>
          <div class="flex min-h-8 items-center justify-between gap-3">
            <SaveStatusChip v-if="touched" :status="saveStatus" />
            <Button variant="outline" size="sm" voice="sentence" class="ml-auto pointer-coarse:h-11" data-testid="position-done" @click="close">
              {{ $t('common.close') }}
            </Button>
          </div>
        </div>

        <button
          v-else-if="editable && textOf(field)"
          :ref="element => setTrigger(field.key, element)"
          type="button"
          class="group/text -mx-2 flex w-[calc(100%+1rem)] items-start gap-3 rounded-md px-2 py-1 text-left text-sm leading-relaxed text-foreground hover:bg-foreground/5 focus-visible:outline-2 focus-visible:outline-ring pointer-coarse:min-h-11"
          :data-testid="`position-edit-${field.key}`"
          @click="requestOpen(field.key)"
        >
          <span class="min-w-0 flex-1"><span class="block max-w-prose whitespace-pre-line wrap-anywhere">{{ textOf(field) }}</span></span>
          <PenLine class="mt-1 size-3.5 shrink-0 text-muted-foreground group-hover/text:text-foreground" aria-hidden="true" />
          <span class="sr-only">{{ $t('common.edit') }}</span>
        </button>
        <FillActionButton
          v-else-if="editable"
          :ref="element => setTrigger(field.key, element)"
          :label="fields.length > 1 ? $t('agenda_templates.ui.write') : addLabel"
          :aria-describedby="fields.length > 1 ? `${id}-${field.key}-label` : undefined"
          :data-testid="`position-edit-${field.key}`"
          @click="requestOpen(field.key)"
        />
        <p v-else class="max-w-prose whitespace-pre-line text-sm leading-relaxed text-foreground wrap-anywhere">
          {{ textOf(field) }}
        </p>
      </div>
    </div>

    <ConfirmDialog
      v-if="editable"
      :open="askedKey !== null"
      :title="$t('agenda_confirmation.reopen_title')"
      :description="$t('agenda_confirmation.reopen_body')"
      :confirm-label="$t('agenda_confirmation.reopen')"
      @update:open="value => { if (!value) askedKey = null }"
      @confirm="confirmOpen"
    />
  </OverviewSection>
</template>

<script setup lang="ts">
import { Forward, PenLine } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, watch, type Component, type ComponentPublicInstance } from 'vue';

import { ConfirmDialog, OverviewSection } from '@/Components/Patterns';
import FillActionButton from '@/Components/Patterns/FillActionButton.vue';
import { ROW_LIST_PANEL_CLASS } from '@/Components/Patterns/panel';
import { Button } from '@/Components/ui/button';
import type { SaveStatus } from '@/Composables/useAgendaItemAutosave';

import AgendaTemplateFieldInput from './AgendaTemplateFieldInput.vue';
import { optionLabel, type AgendaTemplateData, type AgendaTemplateField } from './agendaTemplates';
import SaveStatusChip from './NotesSaveStatusChip.vue';

/** Texts written in place and saved on their own. Every field stays listed, so an empty one is seen. */
const props = withDefaults(defineProps<{
  id: string;
  title: string;
  icon?: Component;
  fields: AgendaTemplateField[];
  values: AgendaTemplateData;
  /** Names the only button of a single, empty field. */
  addLabel?: string;
  /** Who reads what is written here. */
  audience?: string;
  editable?: boolean;
  saveStatus?: SaveStatus;
  errors?: Partial<Record<string, string>>;
  /** Students voted against or abstained. */
  reasoningExpected?: boolean;
  /** Writing takes the confirmation back, so it is asked first. */
  confirmed?: boolean;
}>(), {
  icon: undefined,
  addLabel: '',
  audience: undefined,
  saveStatus: 'idle',
  errors: () => ({}),
});

const emit = defineEmits<{
  change: [key: string, value: string | null];
  save: [];
  writing: [value: boolean];
}>();

const openKey = ref<string | null>(null);
const askedKey = ref<string | null>(null);
const focused = ref(false);
const touched = ref(false);
/** The text on screen; the saved one comes back trimmed and must not move the cursor. */
const text = ref<string | null>(null);

const textOf = (field: AgendaTemplateField): string => {
  const value = props.values[field.key]?.trim() ?? '';

  return field.kind === 'select' ? optionLabel(field, value) ?? value : value;
};
const filledCount = computed(() => props.fields.filter(field => textOf(field)).length);
const shownFields = computed(() => (props.editable ? props.fields : props.fields.filter(field => textOf(field))));
const inputId = (field: AgendaTemplateField) => `${props.id}-${field.key}`;

const draft = computed({
  get: () => text.value,
  set: (value) => {
    text.value = value;
    touched.value = true;
    emit('change', openKey.value!, value);
  },
});

watch(() => (openKey.value ? props.values[openKey.value] : null), (value) => {
  if (!focused.value) text.value = value ?? null;
});

watch(focused, value => emit('writing', value));

const triggers = new Map<string, HTMLElement>();
const setTrigger = (key: string, element: Element | ComponentPublicInstance | null) => {
  const node = element && '$el' in element ? element.$el as HTMLElement : element as HTMLElement | null;
  if (node) triggers.set(key, node);
  else triggers.delete(key);
};

const open = async (key: string) => {
  openKey.value = key;
  text.value = props.values[key] ?? null;
  touched.value = false;
  await nextTick();
  document.getElementById(`${props.id}-${key}`)?.focus();
};

const requestOpen = (key: string) => {
  if (props.confirmed) {
    askedKey.value = key;
    return;
  }
  void open(key);
};

const confirmOpen = () => {
  const key = askedKey.value;
  askedKey.value = null;
  if (key) void open(key);
};

const leave = () => {
  focused.value = false;
  if (touched.value) emit('save');
};

const close = async () => {
  const key = openKey.value;
  openKey.value = null;
  focused.value = false;
  await nextTick();
  if (key) triggers.get(key)?.focus();
};

/** Opens the first field still empty, for the links that lead here. */
const write = () => {
  const field = props.fields.find(candidate => !textOf(candidate)) ?? props.fields[0];
  document.getElementById(props.id)?.scrollIntoView?.({ behavior: 'smooth', block: 'start' });
  if (field) requestOpen(field.key);
};

defineExpose({ write });
</script>
