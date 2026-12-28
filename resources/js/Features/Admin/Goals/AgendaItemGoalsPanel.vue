<template>
  <OverviewSection
    v-if="!sheetOnly"
    id="agenda-item-goals"
    :title="$t('goals.agenda_item.title')"
    :icon="Target"
    variant="home"
    content-ruled
    :empty="!goalLinks.goals.length"
    :empty-text="$t('goals.agenda_item.none_linked')"
    :empty-action="emptyGoalAction"
    data-testid="agenda-item-goals"
  >
    <template #actions>
      <Badge variant="outline">
        {{ $t('goals.experimental') }}
      </Badge>
      <SectionHeaderAction
        v-if="goalLinks.options.length"
        :icon="Link2"
        :label="$t('goals.agenda_item.link')"
        data-testid="agenda-item-link-goal"
        @click="sheetOpen = true"
      />
    </template>
    <LinkedGoalList
      v-if="goalLinks.goals.length"
      :goals="goalLinks.goals"
      frame="panel"
      removable
      @remove="unlink"
    />
  </OverviewSection>

  <SheetForm
    v-model:open="sheetOpen"
    :title="$t('goals.agenda_item.link')"
    :description="$t('goals.agenda_item.link_description')"
    :processing="form.processing"
    :disabled="!form.goal_id"
    @cancel="form.reset()"
    @submit="submit"
  >
    <FormFieldWrapper
      id="agenda-item-goal"
      :label="$tChoice('entities.goal.model', 1)"
      :error="form.errors.goal_id"
    >
      <SingleSelect
        id="agenda-item-goal"
        v-model="selected"
        :options="labelled"
        label-field="label"
        value-field="id"
        :placeholder="entityText('choose', 'goal')"
      />
    </FormFieldWrapper>
  </SheetForm>
</template>

<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Link2, Target } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import SectionHeaderAction from '@/Components/Patterns/SectionHeaderAction.vue';
import SheetForm from '@/Components/Patterns/SheetForm.vue';
import { Badge } from '@/Components/ui/badge';
import SingleSelect from '@/Components/ui/single-select/SingleSelect.vue';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import { ModelEnum } from '@/Types/enums';
import { entityText } from '@/Utils/entityText';

import LinkedGoalList from './LinkedGoalList.vue';
import type { LinkedGoal } from './types';

const props = defineProps<{
  agendaItemId: string;
  /** `options`: goals the reader may still add this item to (AgendaItemController::goalLinks). */
  goalLinks: { goals: LinkedGoal[]; options: LinkedGoal[] };
  /** Only mounts the link sheet (when the section lives in a hidden tab until the first goal is linked). */
  sheetOnly?: boolean;
}>();

const sheetOpen = defineModel<boolean>('sheetOpen', { default: false });
const emptyGoalAction = computed(() =>
  props.goalLinks.options.length
    ? {
        label: $t('goals.agenda_item.link'),
        icon: getEntityTypeDefinition(ModelEnum.GOAL)?.icon,
        run: () => {
          sheetOpen.value = true;
        },
      }
    : undefined,
);
const form = useForm<{ goal_id: string | null }>({ goal_id: null });

const labelled = computed(() =>
  props.goalLinks.options.map((goal) => ({ ...goal, label: `${goal.title} · ${goal.tenant}` })),
);

const selected = computed({
  get: () => labelled.value.find((goal) => goal.id === form.goal_id) ?? null,
  set: (goal: { id: string } | null) => {
    form.goal_id = goal?.id ?? null;
  },
});

function submit(): void {
  form.post(route('agendaItems.goals.store', props.agendaItemId), {
    preserveScroll: true,
    onSuccess: () => {
      form.reset();
      sheetOpen.value = false;
    },
  });
}

function unlink(goal: LinkedGoal): void {
  router.delete(
    route('agendaItems.goals.destroy', { agendaItem: props.agendaItemId, goal: goal.id }),
    { preserveScroll: true },
  );
}
</script>
