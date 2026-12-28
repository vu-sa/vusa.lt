<template>
  <OverviewSection :id variant="home" content-ruled :title :icon>
    <template #actions>
      <span v-if="audience" class="text-sm text-muted-foreground">{{ audience }}</span>
      <span
        v-if="editable && counted"
        class="text-sm text-muted-foreground tabular-nums"
        data-testid="position-progress"
        >{{ filledCount }} / {{ fields.length }}</span
      >
    </template>

    <div :class="ROW_LIST_PANEL_CLASS">
      <!-- The columns of the vote rows above, so the page reads as one form. -->
      <div
        v-for="field in shownFields"
        :key="field.key"
        :class="['p-4', labelled && 'grid gap-x-4 gap-y-2 sm:grid-cols-[10rem_minmax(0,1fr)]']"
        :data-field="field.key"
        :data-filled="Boolean(textOf(field)) || undefined"
        data-row
      >
        <div
          v-if="labelled || openKey === field.key"
          :class="
            labelled
              ? 'flex flex-wrap items-center gap-x-4 gap-y-1 max-sm:justify-between sm:flex-col sm:items-start sm:pt-1'
              : 'sr-only'
          "
        >
          <label
            :id="`${id}-${field.key}-label`"
            :for="openKey === field.key ? inputId(field) : undefined"
            class="text-sm font-medium text-muted-foreground"
            >{{ field.label }}</label
          >
          <span
            v-if="field.shared"
            class="flex items-center gap-1 text-xs text-muted-foreground"
            data-slot="position-shared"
          >
            <Forward class="size-3.5" aria-hidden="true" />{{ $t('agenda_templates.ui.shared') }}
          </span>
        </div>

        <div class="min-w-0 space-y-2">
          <div
            v-if="openKey === field.key"
            class="space-y-2"
            @focusin="focused = true"
            @focusout="leave"
          >
            <AgendaTemplateFieldInput
              :id="inputId(field)"
              v-model="draft"
              :field
              :error="errors[field.key]"
              :aria-describedby="hintOf(field) ? `${inputId(field)}-hint` : undefined"
            />
            <p
              v-if="hintOf(field)"
              :id="`${inputId(field)}-hint`"
              :class="HINT_CLASS"
              data-slot="position-hint"
            >
              <span
                v-if="field.reminder && !textOf(field)"
                class="text-status-attention"
                data-testid="position-reasoning-hint"
                >{{ field.reminder }}</span
              >
              {{ hintOf(field) }}
            </p>
            <div class="flex min-h-8 items-center justify-between gap-3">
              <AgendaItemSaveStatus v-if="touched" :status="saveStatus" @retry="emit('save')" />
              <Button
                variant="outline"
                size="sm"
                voice="sentence"
                class="ml-auto pointer-coarse:h-11"
                data-testid="position-done"
                @click="close"
              >
                {{ $t('common.close') }}
              </Button>
            </div>
          </div>

          <button
            v-else-if="editable && textOf(field)"
            :ref="(element) => setTrigger(field.key, element)"
            type="button"
            class="group/text -mx-2 flex w-[calc(100%+1rem)] items-start gap-3 rounded-md px-2 py-1 text-left text-sm leading-relaxed text-foreground hover:bg-foreground/5 focus-visible:outline-2 focus-visible:outline-ring pointer-coarse:min-h-11"
            :data-testid="`position-edit-${field.key}`"
            @click="requestOpen(field.key)"
          >
            <span class="min-w-0 flex-1"
              ><span class="block max-w-prose wrap-anywhere whitespace-pre-line">{{
                textOf(field)
              }}</span></span
            >
            <PenLine
              class="mt-1 size-3.5 shrink-0 text-muted-foreground group-hover/text:text-foreground"
              aria-hidden="true"
            />
            <span class="sr-only">{{ $t('common.edit') }}</span>
          </button>
          <div v-else-if="editable" class="space-y-2">
            <FillActionButton
              :ref="(element) => setTrigger(field.key, element)"
              :label="labelled ? $t('agenda_templates.ui.write') : addLabel"
              :aria-describedby="
                [labelled && `${id}-${field.key}-label`, hintOf(field) && `${inputId(field)}-hint`]
                  .filter(Boolean)
                  .join(' ') || undefined
              "
              :data-testid="`position-edit-${field.key}`"
              @click="requestOpen(field.key)"
            />
            <p
              v-if="hintOf(field)"
              :id="`${inputId(field)}-hint`"
              :class="HINT_CLASS"
              data-slot="position-hint"
            >
              <span
                v-if="field.reminder"
                class="text-status-attention"
                data-testid="position-reasoning-hint"
                >{{ field.reminder }}</span
              >
              {{ hintOf(field) }}
            </p>
          </div>
          <ClampedText v-else :text="textOf(field)" class="sm:pt-1" />
          <p v-if="errors[field.key]" class="text-sm text-destructive" role="alert">
            {{ errors[field.key] }}
          </p>
        </div>
      </div>
    </div>
  </OverviewSection>
</template>

<script setup lang="ts">
import { Forward, PenLine } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, watch, type Component, type ComponentPublicInstance } from 'vue';

import { OverviewSection } from '@/Components/Patterns';
import ClampedText from '@/Components/Patterns/ClampedText.vue';
import FillActionButton from '@/Components/Patterns/FillActionButton.vue';
import { ROW_LIST_PANEL_CLASS } from '@/Components/Patterns/panel';
import { Button } from '@/Components/ui/button';
import type { SaveStatus } from '@/Composables/useAgendaItemAutosave';

import AgendaItemSaveStatus from './AgendaItemSaveStatus.vue';
import type { WrittenField } from './agendaItemTexts';
import AgendaTemplateFieldInput from './AgendaTemplateFieldInput.vue';
import { optionLabel, type AgendaTemplateData } from './agendaTemplates';

/** Texts written in place and saved on their own. Every field stays listed, so an empty one is seen. */
const props = withDefaults(
  defineProps<{
    id: string;
    title: string;
    icon?: Component;
    fields: WrittenField[];
    values: AgendaTemplateData;
    /** Names the only button of a single, empty field. */
    addLabel?: string;
    /** Who reads what is written here. */
    audience?: string;
    editable?: boolean;
    saveStatus?: SaveStatus;
    errors?: Partial<Record<string, string>>;
    /** Says how many of the fields are written, where all of them are expected. */
    counted?: boolean;
    /** Writing takes the confirmation back, so it is asked first. */
    guard?: (change: () => void) => void;
  }>(),
  {
    icon: undefined,
    addLabel: '',
    audience: undefined,
    saveStatus: 'idle',
    errors: () => ({}),
    guard: (change: () => void) => change(),
  },
);

const emit = defineEmits<{
  change: [key: string, value: string | null];
  save: [];
  writing: [value: boolean];
}>();

const openKey = ref<string | null>(null);
const focused = ref(false);
const touched = ref(false);
/** The text on screen; the saved one comes back trimmed and must not move the cursor. */
const text = ref<string | null>(null);

const textOf = (field: WrittenField): string => {
  const value = props.values[field.key]?.trim() ?? '';

  return field.kind === 'select' ? (optionLabel(field, value) ?? value) : value;
};
/** A section with one field is already named by its heading. */
const labelled = computed(() => props.fields.length > 1);
const filledCount = computed(() => props.fields.filter((field) => textOf(field)).length);
const shownFields = computed(() =>
  props.editable ? props.fields : props.fields.filter((field) => textOf(field)),
);
/** Under the field and worded the same whether it is empty or being written, as in `FormFieldWrapper`. */
const hintOf = (field: WrittenField) => [field.help, field.hint].filter(Boolean).join(' ');
const HINT_CLASS = 'max-w-prose text-xs leading-snug text-pretty text-muted-foreground';
const inputId = (field: WrittenField) => `${props.id}-${field.key}`;

const draft = computed({
  get: () => text.value,
  set: (value) => {
    text.value = value;
    touched.value = true;
    emit('change', openKey.value!, value);
  },
});

watch(
  () => (openKey.value ? props.values[openKey.value] : null),
  (value) => {
    if (!focused.value) text.value = value ?? null;
  },
);

watch(focused, (value) => emit('writing', value));

const triggers = new Map<string, HTMLElement>();
const setTrigger = (key: string, element: Element | ComponentPublicInstance | null) => {
  const node =
    element && '$el' in element ? (element.$el as HTMLElement) : (element as HTMLElement | null);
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

const requestOpen = (key: string) => props.guard(() => void open(key));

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

/** Opens the asked field, or the first one still empty, for the links that lead here. */
const write = (key?: string) => {
  const field =
    props.fields.find((candidate) => candidate.key === key) ??
    props.fields.find((candidate) => !textOf(candidate)) ??
    props.fields[0];
  document.getElementById(props.id)?.scrollIntoView?.({ behavior: 'smooth', block: 'start' });
  if (field) requestOpen(field.key);
};

defineExpose({ write });
</script>
