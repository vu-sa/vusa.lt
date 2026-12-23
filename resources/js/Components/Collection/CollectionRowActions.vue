<template>
  <div
    v-if="actions.length"
    :class="['flex shrink-0 items-center gap-2', layout === 'preview' ? 'justify-start' : 'justify-end']"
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
          actionHoverClass(action),
          stacked && 'max-w-64',
        ]"
        @click="event => activate(action, event)"
      >
        <component :is="action.icon ?? Pencil" v-if="action.icon || action.role === 'edit'" :class="[action === labelledAction ? 'size-3' : 'size-4', 'shrink-0', action.loading && 'animate-spin']" aria-hidden="true" />
        <span v-if="action === labelledAction" class="min-w-0 truncate">{{ fullLabels || stacked ? action.label : (action.shortLabel ?? action.label) }}</span>
      </component>
    </template>
    <RecordActionMenu :actions="overflowActions" :spotlight trigger-size="row" @select="emit('select', $event)" @navigate="emit('navigate', $event)" />
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Pencil } from '@lucide/vue';
import { computed } from 'vue';

import RecordActionMenu from '@/Components/Patterns/RecordActionMenu.vue';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { safeHref } from '@/Utils/safeHref';

import { rowActionIconClass, rowActionLabelledClass, rowActionHoverClass } from './rowActionClasses';

export type CollectionRowAction = AdminRecordAction;

const props = defineProps<{
  actions: CollectionRowAction[];
  fullLabels?: boolean;
  spotlight?: boolean;
  layout?: 'preview';
  /** For `CollectionRow`: its title covers secondary open links on wide rows. */
  stacked?: boolean;
  /** Folds all actions into the menu, with Edit first when available. */
  foldPrimary?: boolean;
}>();
const labelledAction = computed(() =>
  props.actions.find(action => action.primary)
  ?? props.actions.find(action => action.role === 'edit' && !action.menuOnly)
  ?? (props.stacked ? undefined : props.actions.find(action => action.role === 'open' && !action.menuOnly)));
const visibleActions = computed(() => {
  if (props.foldPrimary) return [];

  const edit = props.layout === 'preview'
    ? undefined
    : props.actions.find(action =>
        action.role === 'edit' && !action.menuOnly && action !== labelledAction.value);
  return [labelledAction.value, edit].filter((action): action is CollectionRowAction => Boolean(action));
});
const overflowActions = computed(() => {
  const actions = props.actions.filter(action => !visibleActions.value.includes(action));
  if (props.foldPrimary) {
    return [...actions.filter(action => action.role === 'edit'), ...actions.filter(action => action.role !== 'edit')];
  }

  return props.stacked ? actions.filter(action => action.role !== 'open' || action.menuOnly) : actions;
});

function activate(action: AdminRecordAction, event: MouseEvent): void {
  if (action.disabled || action.loading) {
    event.preventDefault();
    return;
  }
  if (action.href) {
    emit('navigate', action.key);
  }
  else {
    emit('select', action.key);
  }
}

const emit = defineEmits<{
  select: [key: string];
  navigate: [key: string];
}>();

function actionHoverClass(action: CollectionRowAction): string {
  const labelled = action === labelledAction.value;

  return [
    labelled && 'border-(--button-outline-border) bg-(--button-outline-fill) text-foreground active:bg-(--button-outline-active-fill)',
    action.destructive ? 'hover:border-destructive hover:text-destructive' : rowActionHoverClass,
  ].filter(Boolean).join(' ');
}
</script>
