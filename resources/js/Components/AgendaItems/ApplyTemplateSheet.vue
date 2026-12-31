<template>
  <SheetForm
    :open
    :title="schema ? schema.label : $t('agenda_templates.ui.apply')"
    :required-note="schema !== null"
    :description="progress"
    :processing
    :dirty
    :initial-focus="schema ? `${ID_PREFIX}-${firstField}` : undefined"
    @update:open="(value) => value || close()"
    @submit="save"
  >
    <template v-if="!schema">
      <p class="text-sm text-foreground">
        {{ $t('agenda_templates.ui.apply_choose') }}
      </p>
      <ActionChoiceList>
        <ActionChoiceButton
          v-for="choice in choices"
          :key="choice.schema.key"
          :title="choice.schema.label"
          :description="
            $tChoice('meetings.card.agenda_items', choice.count, {
              count: String(choice.count),
            })
          "
          :icon="ClipboardList"
          :data-testid="`apply-template-${choice.schema.key}`"
          @click="choose(choice.schema)"
        />
      </ActionChoiceList>
    </template>

    <template v-else-if="current">
      <p v-if="skipped > 0" class="text-xs text-muted-foreground" data-testid="apply-template-left">
        {{ $t('agenda_templates.ui.apply_skipped', { count: String(skipped) }) }}
      </p>
      <div aria-live="polite">
        <CurrentAgendaTitle
          :title="current.title"
          :context="[current.meeting_title, current.institution].filter(Boolean).join(' · ')"
        />
      </div>
      <AgendaItemTemplateFields
        :key="current.id"
        v-model="data"
        :schema
        :errors
        :id-prefix="ID_PREFIX"
      />
      <p v-if="message" class="text-sm text-destructive" role="alert">
        {{ message }}
      </p>
    </template>

    <template #footer>
      <Button v-if="!schema" type="button" variant="ghost" class="u-touch" @click="close">
        {{ $t('common.cancel') }}
      </Button>
      <template v-else>
        <Button
          type="button"
          variant="ghost"
          class="u-touch"
          :disabled="processing"
          data-testid="apply-template-skip"
          @click="next"
        >
          {{ $t('common.skip') }}
        </Button>
        <Button
          type="submit"
          variant="brand"
          class="u-touch"
          :disabled="processing || !filled"
          data-testid="apply-template-save"
        >
          <Loader2 v-if="processing" class="size-4 animate-spin" />
          {{ isLast ? $t('common.save') : $t('agenda_templates.ui.save_next') }}
        </Button>
      </template>
    </template>
  </SheetForm>
</template>

<script setup lang="ts">
import { ClipboardList, Loader2 } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, nextTick, ref, watch } from 'vue';

import ActionChoiceButton from '@/Components/ActionWindow/ActionChoiceButton.vue';
import ActionChoiceList from '@/Components/ActionWindow/ActionChoiceList.vue';
import { SheetForm } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { apiRequest } from '@/Composables/useApi';

import AgendaItemTemplateFields from './AgendaItemTemplateFields.vue';
import {
  dataFromTitle,
  isTemplateFilled,
  type AgendaTemplateData,
  type AgendaTemplateSchema,
} from './agendaTemplates';
import CurrentAgendaTitle from './CurrentAgendaTitle.vue';
import { trimmed } from './templatedAgendaRows';

export interface TemplateCandidate {
  id: string;
  title: string;
  meeting_title?: string;
  institution?: string;
  /** Keys of the templates its institutions offer. */
  templates: string[];
}

const props = defineProps<{
  open: boolean;
  items: TemplateCandidate[];
  schemas: AgendaTemplateSchema[];
}>();

const emit = defineEmits<{
  'update:open': [value: boolean];
  /** One item now has the template; the ones after it are still untouched. */
  saved: [id: string, template: string];
}>();

const ID_PREFIX = 'apply-template';

const schema = ref<AgendaTemplateSchema | null>(null);
/** Fixed when a template is picked: the list behind changes its rows after every save. */
const queue = ref<TemplateCandidate[]>([]);
const skipped = ref(0);
const index = ref(0);
const data = ref<AgendaTemplateData>({});
const prefilled = ref('{}');
const errors = ref<Record<string, string>>({});
const message = ref<string | null>(null);
const processing = ref(false);

const choices = computed(() =>
  props.schemas
    .map((candidate) => ({
      schema: candidate,
      count: props.items.filter((item) => item.templates.includes(candidate.key)).length,
    }))
    .filter(({ count }) => count > 0),
);

const current = computed(() => queue.value[index.value]);
const isLast = computed(() => index.value === queue.value.length - 1);
const progress = computed(() =>
  schema.value ? `${index.value + 1} / ${queue.value.length}` : undefined,
);
const filled = computed(() => schema.value !== null && isTemplateFilled(schema.value, data.value));
const dirty = computed(
  () => schema.value !== null && JSON.stringify(data.value) !== prefilled.value,
);
const firstField = computed(
  () =>
    schema.value?.fields.find((field) => field.required && !data.value[field.key])?.key ??
    schema.value?.fields[0]?.key,
);

const load = () => {
  data.value =
    schema.value && current.value ? dataFromTitle(schema.value, current.value.title) : {};
  prefilled.value = JSON.stringify(data.value);
  errors.value = {};
  message.value = null;
};

const focusFirst = () =>
  nextTick(() => document.getElementById(`${ID_PREFIX}-${firstField.value}`)?.focus());

const start = (chosen: AgendaTemplateSchema) => {
  schema.value = chosen;
  queue.value = props.items.filter((item) => item.templates.includes(chosen.key));
  skipped.value = props.items.length - queue.value.length;
  index.value = 0;
  load();
};

const choose = (chosen: AgendaTemplateSchema) => {
  start(chosen);
  void focusFirst();
};

/** An answer still on its way would otherwise land in the next selection. */
const close = () => {
  if (!processing.value) emit('update:open', false);
};

watch(
  () => props.open,
  (open) => {
    if (!open) return;
    schema.value = null;
    queue.value = [];
    const [only] = choices.value;
    if (only && choices.value.length === 1) start(only.schema);
  },
  { immediate: true },
);

const next = () => {
  if (isLast.value) {
    close();
    return;
  }

  index.value += 1;
  load();
  void focusFirst();
};

const save = async () => {
  const item = current.value;
  const template = schema.value?.key;
  if (!item || !template || processing.value || !filled.value) return;

  processing.value = true;
  errors.value = {};
  message.value = null;
  const response = await apiRequest(route('agendaItems.update', item.id), {
    method: 'PATCH',
    body: { template, template_data: trimmed(data.value), only_plain: true },
  });
  processing.value = false;

  if (response.ok) {
    emit('saved', item.id, template);
    next();
    return;
  }

  errors.value = Object.fromEntries(
    Object.entries(response.errors ?? {}).map(([key, [first]]) => [key, first ?? '']),
  );
  const shown = schema.value?.fields.some((field) => errors.value[`template_data.${field.key}`]);
  message.value = shown ? null : (response.message ?? $t('action_window.common.error'));
};
</script>
