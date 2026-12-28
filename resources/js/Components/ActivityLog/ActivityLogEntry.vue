<template>
  <div class="space-y-2">
    <div class="flex items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <div
          :class="[
            'flex h-6 w-6 shrink-0 items-center justify-center rounded-full',
            eventStyle.badgeClass,
          ]"
        >
          <component :is="eventStyle.icon" class="h-3.5 w-3.5" :class="eventStyle.iconClass" />
        </div>
        <span class="text-sm font-medium">{{ $t(`activity.event.${entry.event}`) }}</span>
        <Badge v-if="!entry.subject.is_root" variant="outline">
          {{ entry.subject.label }}
        </Badge>
      </div>
      <div class="shrink-0">
        <UserPopover v-if="entry.causer" :size="18" show-name :user="entry.causer" />
        <span v-else class="text-xs text-muted-foreground">{{ $t('activity.system') }}</span>
      </div>
    </div>

    <div v-if="entry.event === 'updated' && entry.changes.length > 0" class="ml-8 space-y-1.5">
      <ActivityChangeRow v-for="change in entry.changes" :key="change.key" :change />
    </div>

    <div v-if="entry.event === 'relation_updated' && entry.relation_change" class="ml-8">
      <ActivityRelationChange :change="entry.relation_change" />
    </div>

    <p :title="entry.created_at ?? undefined" class="ml-8 text-xs text-muted-foreground">
      {{ relativeTime }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { ArrowUpDown, History, Pencil, Plus, Trash2, Users } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import UserPopover from '@/Components/Avatars/UserPopover.vue';
import { Badge } from '@/Components/ui/badge';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import type { ActivityEntry, ActivityEvent } from '@/Types/activityLog';

import ActivityChangeRow from './ActivityChangeRow.vue';
import ActivityRelationChange from './ActivityRelationChange.vue';

const props = defineProps<{
  entry: ActivityEntry;
}>();

const EVENT_STYLES: Record<
  ActivityEvent,
  { icon: typeof Plus; badgeClass: string; iconClass: string }
> = {
  created: {
    icon: Plus,
    badgeClass: 'bg-status-success-surface',
    iconClass: 'text-status-success',
  },
  updated: {
    icon: Pencil,
    badgeClass: 'bg-status-info-surface',
    iconClass: 'text-status-info',
  },
  deleted: {
    icon: Trash2,
    badgeClass: 'bg-status-danger-surface',
    iconClass: 'text-status-danger',
  },
  restored: {
    icon: History,
    badgeClass: 'bg-status-attention-surface',
    iconClass: 'text-status-attention',
  },
  relation_updated: {
    icon: Users,
    badgeClass: 'bg-status-progress-surface',
    iconClass: 'text-status-progress',
  },
  content_reordered: {
    icon: ArrowUpDown,
    badgeClass: 'bg-status-progress-surface',
    iconClass: 'text-status-progress',
  },
};

const eventStyle = computed(() => EVENT_STYLES[props.entry.event] ?? EVENT_STYLES.updated);

const { formatNearDate } = useDateFormatter();
const relativeTime = computed(() => formatNearDate(props.entry.created_at));
</script>
