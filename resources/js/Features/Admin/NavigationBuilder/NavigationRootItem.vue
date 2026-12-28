<template>
  <div class="u-panel">
    <div class="flex items-center gap-2 border-b p-3">
      <button
        type="button"
        class="nav-root-handle cursor-grab touch-none text-muted-foreground hover:text-foreground active:cursor-grabbing"
        :aria-label="`${$t('Tempti')}: ${rootName}`"
      >
        <GripVertical class="size-4" />
      </button>
      <span class="text-base font-semibold" :class="[!root.is_active && 'text-muted-foreground']">{{
        rootName
      }}</span>
      <Badge v-if="!root.is_active" variant="secondary">
        {{ $t('navigation.builder.inactive') }}
      </Badge>

      <div class="ml-auto flex items-center gap-2">
        <Tooltip>
          <TooltipTrigger as-child>
            <!-- See NavigationLinkCard.vue for why the Switch needs this wrapper:
                 TooltipTrigger's `as-child` merges its own `data-state` onto whatever
                 single element it wraps, which would otherwise clobber the Switch's
                 own `data-state` (checked/unchecked) and blank out its color classes. -->
            <span class="inline-flex">
              <Switch
                :aria-label="`${$t('navigation.builder.active')}: ${rootName}`"
                :disabled="pending"
                :model-value="root.is_active"
                @update:model-value="(val) => $emit('toggle-active', root, val)"
              />
            </span>
          </TooltipTrigger>
          <TooltipContent>
            {{
              root.is_active ? $t('navigation.builder.active') : $t('navigation.builder.inactive')
            }}
          </TooltipContent>
        </Tooltip>
        <ActivityLogSheet
          v-model:open="historyOpen"
          subject-type="navigation"
          :subject-id="String(root.id)"
          hide-trigger
        />
        <Button
          size="icon-sm"
          variant="ghost"
          :title="$t('activity.title')"
          :aria-label="`${$t('activity.title')}: ${rootName}`"
          @click="historyOpen = true"
        >
          <History class="size-4" aria-hidden="true" />
        </Button>
        <Button
          size="icon-sm"
          variant="ghost"
          data-testid="edit-root"
          :aria-label="`${$t('common.edit')}: ${rootName}`"
          @click="$emit('edit', root)"
        >
          <Pencil class="size-4" aria-hidden="true" />
        </Button>
        <AlertDialog>
          <AlertDialogTrigger as-child>
            <Button
              :disabled="pending"
              size="icon-sm"
              variant="ghost"
              class="text-destructive hover:text-destructive"
              :aria-label="`${$t('common.delete')}: ${rootName}`"
            >
              <Trash2 class="size-4" />
            </Button>
          </AlertDialogTrigger>
          <AlertDialogContent>
            <AlertDialogHeader>
              <AlertDialogTitle destructive>
                {{ $t('navigation.builder.delete_confirm_title') }}
              </AlertDialogTitle>
              <AlertDialogDescription>{{
                $t('navigation.builder.delete_confirm_description')
              }}</AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
              <AlertDialogCancel>{{ $t('common.cancel') }}</AlertDialogCancel>
              <AlertDialogAction
                variant="destructive"
                :disabled="pending"
                @click="$emit('delete', root)"
              >
                {{ $t('common.delete') }}
              </AlertDialogAction>
            </AlertDialogFooter>
          </AlertDialogContent>
        </AlertDialog>
      </div>
    </div>

    <div
      class="grid gap-3 p-3 lg:grid-cols-3"
      :class="[!root.is_active && 'text-muted-foreground']"
    >
      <NavigationColumn
        v-for="(column, index) in root.links"
        :key="index"
        :ref="(instance) => setColumnRef(instance, index)"
        :pending
        :links="column"
        :index
        @toggle-active="(link, val) => $emit('toggle-link-active', link, val)"
        @delete="(link) => $emit('delete-link', link)"
      />
    </div>

    <div class="border-t p-2">
      <Button
        :as="Link"
        variant="ghost"
        size="sm"
        class="gap-1.5"
        :href="route('navigation.create', { parent_id: root.id, lang: root.lang })"
      >
        <Plus class="size-3.5" />
        {{ $t('navigation.builder.add_link') }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { GripVertical, History, Pencil, Plus, Trash2 } from '@lucide/vue';
import { insertNodeAt, removeNode } from '@vueuse/integrations/useSortable';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, shallowRef, unref } from 'vue';

import ActivityLogSheet from '@/Components/ActivityLog/ActivityLogSheet.vue';
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/Components/ui/alert-dialog';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Switch } from '@/Components/ui/switch';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/Components/ui/tooltip';
import { useMotionAwareSortable } from '@/Composables/useMotionAwareSortable';

import NavigationColumn from './NavigationColumn.vue';
import type { AdminNavigationLink, AdminNavigationRoot } from './types';

const props = defineProps<{
  pending?: boolean;
  root: AdminNavigationRoot;
}>();

const historyOpen = ref(false);
const rootName = computed(() => props.root.name || `#${props.root.id}`);

defineEmits<{
  (event: 'toggle-link-active', link: AdminNavigationLink, value: boolean): void;
  (event: 'delete-link', link: AdminNavigationLink): void;
  (event: 'toggle-active', root: AdminNavigationRoot, value: boolean): void;
  (event: 'delete', root: AdminNavigationRoot): void;
  (event: 'edit', root: AdminNavigationRoot): void;
}>();

// `@vueuse/integrations`' useSortable only wires SortableJS's `onUpdate` (same-list
// reorder) — it has no built-in support for moving an item between two *different*
// lists (see its source: the only default option is `onUpdate: moveArrayElement`).
// A cross-column drag needs a handler that can see and splice both of a root's
// columns at once, which one column's own isolated component instance can't do —
// hence registering all 3 columns' Sortable instances here instead of inside
// NavigationColumn itself.
//
// `links` is always exactly 3 column arrays (see types.ts), so 3 stable refs cover
// every root without needing a dynamic ref array.
type ColumnInstance = { el?: HTMLElement | null } | null;
const columnEls = [
  shallowRef<HTMLElement | null>(null),
  shallowRef<HTMLElement | null>(null),
  shallowRef<HTMLElement | null>(null),
];

const setColumnRef = (instance: unknown, index: number) => {
  const typed = instance as ColumnInstance;
  columnEls[index].value = typed ? (unref(typed.el) ?? null) : null;
};

/** The subset of SortableJS's `onEnd` event payload this handler reads. `sortablejs`
 * ships no type declarations of its own (no @types package either), so this is a
 * minimal local shape rather than an unresolvable import. */
interface SortEndEvent {
  item: HTMLElement;
  from: HTMLElement;
  to: HTMLElement;
  oldIndex?: number;
  newIndex?: number;
}

/** Same rationale as SortEndEvent — the subset of SortableJS's `onMove` payload used
 * to decide whether a drop is allowed. */
interface SortMoveEvent {
  dragged: HTMLElement;
  from: HTMLElement;
  to: HTMLElement;
}

function isCard(link: AdminNavigationLink | undefined): boolean {
  return link?.extra_attributes?.type === 'card';
}

function findLinkById(id: number): AdminNavigationLink | undefined {
  for (const column of props.root.links) {
    const found = column.find((l) => l.id === id);
    if (found) {
      return found;
    }
  }
  return undefined;
}

// Cards fill their column edge to edge on the public site, so a column holds either cards or other items.
function handleSortMove(evt: SortMoveEvent): boolean {
  if (evt.to === evt.from) {
    return true;
  }

  const toIndex = columnEls.findIndex((elRef) => elRef.value === evt.to);
  if (toIndex === -1) {
    return true;
  }

  const targetColumn = props.root.links[toIndex];
  const draggedLink = findLinkById(Number(evt.dragged.dataset.linkId));

  if (isCard(draggedLink)) {
    return targetColumn.every(isCard);
  }

  return !targetColumn.some(isCard);
}

function handleSortEnd(evt: SortEndEvent) {
  const fromIndex = columnEls.findIndex((elRef) => elRef.value === evt.from);
  const toIndex = columnEls.findIndex((elRef) => elRef.value === evt.to);

  if (fromIndex === -1 || toIndex === -1 || evt.oldIndex == null || evt.newIndex == null) {
    return;
  }

  // SortableJS already moved the real DOM node as the user dragged. Revert that
  // (mirroring vueuse's own moveArrayElement) so Vue's reactive re-render — driven
  // by the array splices below — is the single source of truth for DOM structure,
  // rather than SortableJS and Vue fighting over the same nodes.
  removeNode(evt.item);
  insertNodeAt(evt.from, evt.item, evt.oldIndex);

  const sourceColumn = props.root.links[fromIndex];
  const targetColumn = props.root.links[toIndex];
  const [moved] = sourceColumn.splice(evt.oldIndex, 1);

  if (!moved) {
    return;
  }

  // The insert into the target column is deferred to the next tick — mirroring
  // vueuse's own `moveArrayElement` exactly. Splicing both arrays synchronously in
  // the same tick let Vue's reconciliation race the manual DOM revert above: the
  // *target* NavigationColumn (a sibling component instance, so it can't reuse the
  // node the source instance is about to unmount) would sometimes mount a fresh node
  // for the moved item before the source instance's own patch got round to removing
  // the reverted one, leaving a visual duplicate behind in the source column.
  nextTick(() => {
    targetColumn.splice(evt.newIndex, 0, moved);
  });
}

// Registered at setup top level (NOT inside onMounted — vueuse's own tryOnMounted
// silently drops a nested onMounted registration, since Vue has already snapshotted
// the hook queue by the time it would run, so nothing was ever dragging before this
// fix). `watchElement: true` rebinds Sortable if the column's DOM node is ever
// replaced, so drag keeps working after any parent re-render.
columnEls.forEach((elRef, index) => {
  useMotionAwareSortable(elRef, props.root.links[index], {
    watchElement: true,
    group: `nav-links-${props.root.id}`,
    animation: 150,
    handle: '.nav-link-handle',
    draggable: '.nav-link-card',
    onMove: handleSortMove,
    // Handling everything through onEnd (instead of leaving vueuse's default
    // onUpdate active) keeps same-column reorders and cross-column moves on one
    // consistent code path — onEnd fires for both, with `evt.from === evt.to`
    // identifying a same-column reorder.
    onUpdate: () => {},
    onEnd: handleSortEnd,
  });
});
</script>
