<template>
  <div
    class="flex size-9 shrink-0 items-center justify-center pointer-coarse:size-11"
    data-slot="task-completion-control"
  >
    <RotateCw v-if="loading" class="size-4 animate-spin text-muted-foreground" aria-hidden="true" />

    <!-- The system closes an automatic task itself: show how far it has got, not a checkbox. -->
    <span
      v-else-if="task.can_be_manually_completed === false && task.progress"
      class="relative flex size-6 items-center justify-center"
      :title="`${task.progress.current} / ${task.progress.total} ${$t('completed')}`"
    >
      <svg class="size-6 -rotate-90" viewBox="0 0 24 24" aria-hidden="true">
        <circle
          cx="12"
          cy="12"
          r="10"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          class="text-muted"
        />
        <circle
          cx="12"
          cy="12"
          r="10"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          :stroke-dasharray="`${(task.progress.percentage / 100) * 62.8} 62.8`"
          :style="{ color: familyStyle(getTaskActionFamily(task.action_type)).color }"
        />
      </svg>
      <span class="sr-only">{{ task.progress.current }} / {{ task.progress.total }}</span>
    </span>

    <span
      v-else-if="task.can_be_manually_completed === false"
      class="flex size-6 items-center justify-center rounded-xs border border-border"
      :style="familyStyle(getTaskActionFamily(task.action_type))"
      :title="$t('tasks.manager.completes_automatically')"
    >
      <component :is="getTaskActionIcon(task.action_type)" class="size-3.5" aria-hidden="true" />
      <span class="sr-only">{{ $t('tasks.manager.completes_automatically') }}</span>
    </span>

    <Checkbox
      v-else-if="canCompleteByHand(task)"
      class="relative after:absolute after:-inset-2.5 pointer-coarse:after:-inset-3.5"
      :model-value="Boolean(task.completed_at)"
      :aria-label="
        task.completed_at ? $t('tasks.collection.reopen') : $t('tasks.collection.complete')
      "
      @update:model-value="emit('toggle')"
    />
  </div>
</template>

<script setup lang="ts">
import { RotateCw } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { Checkbox } from '@/Components/ui/checkbox';
import {
  canCompleteByHand,
  getTaskActionFamily,
  getTaskActionIcon,
  type TaskDisplayData,
} from '@/Composables/useTaskPresentation';
import { familyStyle } from '@/Constants/entityTypes';

defineProps<{
  task: TaskDisplayData;
  loading?: boolean;
}>();

const emit = defineEmits<{
  toggle: [];
}>();
</script>
