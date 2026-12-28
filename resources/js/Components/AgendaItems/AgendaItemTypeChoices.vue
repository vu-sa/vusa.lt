<template>
  <ActionChoiceList>
    <ActionChoiceButton
      v-for="option in options"
      :key="option.value"
      :title="option.label"
      :description="option.description"
      :icon="option.icon"
      :selected="option.value === form.type"
      indicator="check"
      :data-testid="`agenda-item-type-${option.value}`"
      @click="choose(option.value)"
    />
  </ActionChoiceList>
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';

import ActionChoiceButton from '@/Components/ActionWindow/ActionChoiceButton.vue';
import ActionChoiceList from '@/Components/ActionWindow/ActionChoiceList.vue';
import type { AgendaItemFormData } from '@/Composables/useAgendaItemAutosave';

import { agendaItemTypeOptions, applyAgendaItemType, type AgendaItemType } from './agendaItemTypes';

const props = defineProps<{
  /** The live, autosaving form: a choice is the whole answer, so it saves. */
  form: InertiaForm<AgendaItemFormData>;
  /** The types the item's template offers; all of them without one. */
  allowedTypes?: AgendaItemType[];
}>();

const emit = defineEmits<{ chosen: [] }>();

const options = computed(() => agendaItemTypeOptions(props.allowedTypes));

function choose(value: AgendaItemType): void {
  applyAgendaItemType(props.form, value);
  emit('chosen');
}
</script>
