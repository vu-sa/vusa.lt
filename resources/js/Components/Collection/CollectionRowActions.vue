<template>
  <div
    v-if="actions.length"
    :class="[
      'flex shrink-0 items-center gap-2',
      layout === 'preview' ? 'justify-start' : 'justify-end',
    ]"
    data-slot="collection-row-actions"
  >
    <template v-for="action in visibleActions" :key="action.key">
      <component
        :is="action.href && !action.external && !action.plain ? Link : action.href ? 'a' : 'button'"
        :data-action="action.key"
        :data-collection-row-action="action === labelledAction ? 'primary' : undefined"
        :href="safeHref(action.href)"
        :type="action.href ? undefined : 'button'"
        :target="action.external ? '_blank' : undefined"
        :rel="action.external ? 'noopener noreferrer' : undefined"
        :disabled="!action.href && (action.disabled || action.loading) ? true : undefined"
        :aria-busy="action.loading || undefined"
        :aria-disabled="action.disabled || action.loading || undefined"
        :tabindex="action.href && (action.disabled || action.loading) ? -1 : undefined"
        :aria-label="action === labelledAction ? undefined : action.label"
        :title="action === labelledAction ? undefined : action.label"
        :class="[
          action === labelledAction ? rowActionLabelledClass : rowActionIconClass,
          (action.disabled || action.loading) && 'pointer-events-none opacity-50',
          action.destructive &&
            'hover:border-destructive hover:bg-destructive/5 hover:text-destructive',
          stacked && 'max-w-64',
        ]"
        @click="(event) => activate(action, event)"
      >
        <component
          :is="resolveActionIcon(action)"
          v-if="resolveActionIcon(action)"
          :class="[
            action.role === 'edit' ? rowActionPencilClass : 'size-4',
            'shrink-0',
            action.loading && 'animate-spin',
          ]"
          aria-hidden="true"
        />
        <span v-if="action === labelledAction" class="min-w-0 truncate">{{
          fullLabels || stacked ? action.label : (action.shortLabel ?? action.label)
        }}</span>
      </component>
    </template>
    <RecordActionMenu
      :actions="overflowActions"
      trigger-size="row"
      @select="emit('select', $event)"
      @navigate="emit('navigate', $event)"
    />
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

import RecordActionMenu from '@/Components/Patterns/RecordActionMenu.vue';
import { resolveActionIcon, type AdminRecordAction } from '@/Types/AdminRecordAction';
import { safeHref } from '@/Utils/safeHref';

import {
  rowActionIconClass,
  rowActionLabelledClass,
  rowActionPencilClass,
} from './rowActionClasses';

export type CollectionRowAction = AdminRecordAction;

const props = defineProps<{
  actions: CollectionRowAction[];
  fullLabels?: boolean;
  layout?: 'preview';
  /** For `CollectionRow`: its title covers secondary open links on wide rows. */
  stacked?: boolean;
  /** Folds all actions into the menu, with Edit first when available. */
  foldPrimary?: boolean;
}>();
const labelledAction = computed(
  () =>
    props.actions.find((action) => action.primary) ??
    props.actions.find((action) => action.role === 'edit' && !action.menuOnly) ??
    (props.stacked
      ? undefined
      : props.actions.find((action) => action.role === 'open' && !action.menuOnly)),
);
const visibleActions = computed(() => {
  if (props.foldPrimary) return [];

  const edit =
    props.layout === 'preview'
      ? undefined
      : props.actions.find(
          (action) => action.role === 'edit' && !action.menuOnly && action !== labelledAction.value,
        );
  return [labelledAction.value, edit].filter((action): action is CollectionRowAction =>
    Boolean(action),
  );
});
const overflowActions = computed(() => {
  const actions = props.actions.filter((action) => !visibleActions.value.includes(action));
  if (props.foldPrimary) {
    return [
      ...actions.filter((action) => action.role === 'edit'),
      ...actions.filter((action) => action.role !== 'edit'),
    ];
  }

  return props.stacked
    ? actions.filter((action) => action.role !== 'open' || action.menuOnly)
    : actions;
});

function activate(action: AdminRecordAction, event: MouseEvent): void {
  if (action.disabled || action.loading) {
    event.preventDefault();
    return;
  }
  if (action.href) {
    emit('navigate', action.key);
  } else {
    emit('select', action.key);
  }
}

const emit = defineEmits<{
  select: [key: string];
  navigate: [key: string];
}>();
</script>
