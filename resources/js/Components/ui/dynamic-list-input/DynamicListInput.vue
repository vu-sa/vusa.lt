<template>
  <fieldset class="min-w-0 space-y-3" data-dynamic-list :disabled>
    <!-- Empty state -->
    <div
      v-if="items.length === 0"
      class="flex flex-col items-center justify-center u-panel border-dashed p-6 text-center"
    >
      <component :is="emptyIcon" v-if="emptyIcon" class="mb-2 size-8 text-muted-foreground" />
      <p class="text-sm text-muted-foreground">
        {{ emptyText }}
      </p>
      <Button
        type="button"
        variant="outline"
        size="sm"
        class="mt-3"
        :disabled="!canAdd"
        @click="addItem"
      >
        <Plus class="mr-2 size-4" />
        {{ addFirstText }}
      </Button>
    </div>

    <!-- Items list -->
    <template v-else>
      <div ref="list" class="space-y-3">
        <div
          v-for="(item, index) in items"
          :key="itemKey?.(item) ?? itemKeys[index]"
          data-dynamic-list-row
          class="relative u-panel"
          :class="compact ? 'py-3 pr-13 pl-7' : 'p-4'"
        >
          <div
            v-if="compact && !sortingDisabled"
            :data-sort-handle="handleId"
            class="absolute inset-y-0 left-0 flex w-6 cursor-grab touch-none items-center justify-center rounded-l-[calc(var(--radius-lg)-1px)] text-muted-foreground hover:bg-foreground/[0.07] active:cursor-grabbing"
            aria-hidden="true"
          >
            <GripVertical class="size-3.5" />
          </div>

          <Button
            v-if="compact && canRemove(item)"
            type="button"
            variant="ghost"
            size="icon-sm"
            :aria-label="$t('common.delete')"
            class="absolute top-1.5 right-1.5 text-muted-foreground hover:text-destructive"
            :disabled="!canRemoveFromList"
            @click="removeItem(index)"
          >
            <Trash2 class="size-3.5" />
          </Button>

          <div v-if="!compact" class="mb-3 flex items-center gap-2">
            <div
              v-if="!sortingDisabled"
              :data-sort-handle="handleId"
              class="flex size-7 shrink-0 cursor-grab touch-none items-center justify-center rounded-md text-muted-foreground hover:bg-foreground/[0.07] active:cursor-grabbing pointer-coarse:size-11"
              aria-hidden="true"
            >
              <GripVertical class="size-4" />
            </div>

            <!-- Item number -->
            <span class="text-2xs font-bold tracking-wider text-muted-foreground uppercase">
              #{{ index + 1 }}
            </span>

            <!-- Delete button -->
            <Button
              v-if="canRemove(item)"
              type="button"
              variant="ghost"
              size="icon-sm"
              :aria-label="$t('common.delete')"
              class="ml-auto shrink-0 text-muted-foreground hover:text-destructive"
              :disabled="!canRemoveFromList"
              @click="removeItem(index)"
            >
              <Trash2 class="size-4" />
            </Button>
          </div>

          <!-- Custom item content via slot -->
          <slot name="item" :item :index :update="(newItem: T) => updateItem(index, newItem)" />
        </div>
      </div>

      <!-- Add button -->
      <Button
        v-if="belowMaximum"
        type="button"
        variant="outline"
        size="sm"
        class="w-full border-dashed"
        :disabled
        @click="addItem"
      >
        <Plus class="mr-2 size-4" />
        {{ addText }}
      </Button>
    </template>
  </fieldset>
</template>

<script setup lang="ts" generic="T">
import { GripVertical, Plus, Trash2 } from '@lucide/vue';
import { computed, ref, useId, useTemplateRef, watch, type Component } from 'vue';

import { Button } from '@/Components/ui/button';
import { useMotionAwareSortable } from '@/Composables/useMotionAwareSortable';

const props = withDefaults(
  defineProps<{
    /** Maximum number of items allowed */
    max?: number;
    disabled?: boolean;
    /** Allow removing all items (empty list) */
    allowEmpty?: boolean;
    canRemove?: (item: T) => boolean;
    /** Text for empty state */
    emptyText?: string;
    /** Text for "Add first" button */
    addFirstText?: string;
    /** Text for "Add" button */
    addText?: string;
    /** Icon for empty state */
    emptyIcon?: Component;
    /** Factory function to create new items */
    createItem: () => T;
    itemKey?: (item: T) => string | number;
    sortable?: boolean;
    /**
     * Drop the full-width header row (drag handle + #N + delete) above every item in
     * favor of a left rail + top-right delete icon — reclaims vertical
     * space for editors that stack many short items (accordion entries, carousel slides).
     */
    compact?: boolean;
  }>(),
  {
    allowEmpty: false,
    canRemove: () => true,
    emptyText: 'No items added yet',
    addFirstText: 'Add first item',
    addText: 'Add item',
    compact: false,
    sortable: true,
  },
);

const items = defineModel<T[]>({ default: () => [] });

// Generate stable keys for list items
const itemKeys = ref<number[]>([]);
let keyCounter = 0;

function resyncKeys(currentLength: number) {
  if (itemKeys.value.length === currentLength) return;
  if (itemKeys.value.length < currentLength) {
    for (let i = itemKeys.value.length; i < currentLength; i++) {
      itemKeys.value.push(keyCounter++);
    }
  } else {
    itemKeys.value.length = currentLength;
  }
}

// Keep keys in sync whenever the items array changes length — including a wholesale
// replacement from outside this component (form load, undo/redo), which previously
// left itemKeys stale since only additions were handled here.
watch(
  () => items.value?.length,
  (newLen) => {
    if (newLen === undefined) return;
    resyncKeys(newLen);
  },
  { immediate: true },
);

const list = useTemplateRef<HTMLElement>('list');
const handleId = useId();
const sortingDisabled = computed(() => !props.sortable || props.disabled || items.value.length < 2);
const belowMaximum = computed(() => props.max === undefined || items.value.length < props.max);
const canAdd = computed(() => !props.disabled && belowMaximum.value);
const canRemoveFromList = computed(
  () => !props.disabled && (props.allowEmpty || items.value.length > 1),
);

const sortableOptions = {
  handle: `[data-sort-handle="${handleId}"]`,
  draggable: '>[data-dynamic-list-row]',
  direction: 'vertical',
  animation: 150,
  forceFallback: true,
  fallbackOnBody: true,
  ghostClass: 'opacity-40',
  watchElement: true,
  disabled: sortingDisabled.value,
  onUpdate: ({
    item,
    from,
    oldIndex,
    newIndex,
  }: {
    item: HTMLElement;
    from: HTMLElement;
    oldIndex?: number;
    newIndex?: number;
  }) => {
    if (oldIndex === undefined || newIndex === undefined || oldIndex === newIndex) return;

    // Restore the DOM before Vue moves the keyed rows.
    const originalSibling = from.children[oldIndex + Number(newIndex < oldIndex)] ?? null;
    from.insertBefore(item, originalSibling);

    if (sortingDisabled.value || oldIndex >= items.value.length || newIndex >= items.value.length)
      return;

    const nextItems = [...items.value];
    const nextKeys = [...itemKeys.value];
    const [movedItem] = nextItems.splice(oldIndex, 1);
    const [movedKey] = nextKeys.splice(oldIndex, 1);
    nextItems.splice(newIndex, 0, movedItem!);
    nextKeys.splice(newIndex, 0, movedKey!);
    itemKeys.value = nextKeys;
    items.value = nextItems;
  },
};

const sortableList = useMotionAwareSortable(list, items, sortableOptions);

watch([sortingDisabled, list], () => sortableList.option('disabled', sortingDisabled.value), {
  flush: 'post',
});

function addItem() {
  if (!canAdd.value) return;

  const newItem = props.createItem();
  items.value = [...items.value, newItem];
  itemKeys.value.push(keyCounter++);
}

function updateItem(index: number, newItem: T) {
  if (props.disabled) return;

  const newItems = [...items.value];
  newItems[index] = newItem;
  items.value = newItems;
}

function removeItem(index: number) {
  const item = items.value[index];
  if (!canRemoveFromList.value || item === undefined || !props.canRemove(item)) return;

  const newItems = [...items.value];
  newItems.splice(index, 1);
  itemKeys.value.splice(index, 1);
  items.value = newItems;
}
</script>
