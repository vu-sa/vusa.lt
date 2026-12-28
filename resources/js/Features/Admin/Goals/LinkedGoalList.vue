<template>
  <CollectionRowList
    v-if="goals.length"
    :items="goals"
    :frame
    :item-key="(goal) => goal.id"
    data-testid="linked-goal-list"
  >
    <template #default="{ item: goal }">
      <div :class="['flex min-h-11 items-center gap-3', ROW_PADDING_CLASS]">
        <Link
          :href="route('goals.show', goal.id)"
          data-collection-open
          class="flex min-w-0 flex-1 items-center gap-3 hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
        >
          <GoalIcon class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
          <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ goal.title }}</span>
          <span class="text-xs text-muted-foreground">{{ goal.tenant }}</span>
        </Link>
        <StatusBadge :status="goalStatuses[goal.status]" />
        <Button
          v-if="removable && goal.can_update !== false"
          variant="ghost"
          size="sm"
          voice="sentence"
          @click="emit('remove', goal)"
        >
          {{ $t('goals.problems.unlink') }}
        </Button>
      </div>
    </template>
  </CollectionRowList>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS, type RowListFrame } from '@/Components/Collection/rowList';
import { GoalIcon } from '@/Components/icons';
import { StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { goalStatuses } from '@/Constants/statusIcons';

import type { LinkedGoal } from './types';

withDefaults(defineProps<{ goals: LinkedGoal[]; removable?: boolean; frame?: RowListFrame }>(), {
  frame: 'panel',
});

const emit = defineEmits<{ remove: [goal: LinkedGoal] }>();
</script>
