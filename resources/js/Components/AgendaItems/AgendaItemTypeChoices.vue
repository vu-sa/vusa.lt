<template>
  <div class="space-y-2" data-slot="agenda-item-type-choices">
    <!-- Side by side only where both explanations still fit. -->
    <div
      v-if="main.length"
      :class="[
        'grid gap-2',
        !allLarge && 'grid-cols-[repeat(auto-fit,minmax(min(100%,17rem),1fr))]',
      ]"
    >
      <ActionChoiceButton
        v-for="option in main"
        :key="option.value"
        :title="option.label"
        :description="option.description"
        :icon="option.icon"
        :selected="option.value === form.type"
        indicator="check"
        :data-testid="`agenda-item-type-${option.value}`"
        @click="choose(option.value, $event)"
      />
    </div>
    <div v-if="rare.length" class="flex flex-wrap items-center gap-1.5 sm:gap-2">
      <button
        v-for="option in rare"
        :key="option.value"
        type="button"
        :aria-pressed="option.value === form.type"
        :class="[
          CHOICE_CLASS,
          'min-h-9 items-center px-2.5 py-1 max-sm:gap-1.5 max-sm:px-2 pointer-coarse:min-h-11',
          stateClass(option.value),
        ]"
        :data-testid="`agenda-item-type-${option.value}`"
        @click="choose(option.value, $event)"
      >
        <component :is="option.icon" class="size-4 shrink-0" aria-hidden="true" />
        {{ option.label }}
      </button>
      <InfoHint :title="$t('meetings.item.type')">
        <dl class="space-y-2">
          <div v-for="option in rare.filter(({ description }) => description)" :key="option.value">
            <dt class="font-medium text-foreground">
              {{ option.label }}
            </dt>
            <dd class="text-muted-foreground">
              {{ option.description }}
            </dd>
          </div>
        </dl>
      </InfoHint>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import ActionChoiceButton from '@/Components/ActionWindow/ActionChoiceButton.vue';
import { InfoHint } from '@/Components/Patterns';
import type { AgendaItemFormData } from '@/Composables/useAgendaItemAutosave';

import { agendaItemTypeOptions, applyAgendaItemType, type AgendaItemType } from './agendaItemTypes';

/** The two types nearly every item has come first and large; the rare ones stay small. */
const props = defineProps<{
  /** The live, autosaving form: a choice is the whole answer, so it saves. */
  form: InertiaForm<AgendaItemFormData>;
  /** The types the item's template offers; all of them without one. */
  allowedTypes?: AgendaItemType[];
  /** Every type as a full card, where the choice is all there is to see. */
  allLarge?: boolean;
}>();

/** Sent before the page redraws, with the tapped button, so a parent can animate from it. */
const emit = defineEmits<{ chosen: [button: HTMLElement] }>();

const CHOICE_CLASS =
  'flex gap-2 rounded-md border text-left text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand/40';
const stateClass = (value: AgendaItemType) =>
  value === props.form.type
    ? 'border-brand bg-brand/10 text-foreground'
    : 'border-border bg-background text-muted-foreground hover:border-foreground/30 hover:text-foreground';

const options = computed(() => agendaItemTypeOptions(props.allowedTypes));
const main = computed(() => options.value.filter(({ common }) => common || props.allLarge));
const rare = computed(() => options.value.filter(({ common }) => !common && !props.allLarge));

function choose(value: AgendaItemType, event: MouseEvent): void {
  applyAgendaItemType(props.form, value);
  emit('chosen', event.currentTarget as HTMLElement);
}
</script>
