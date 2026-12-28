<template>
  <div class="flex flex-col gap-3">
    <div class="flex items-center justify-between border-b border-border pb-2.5">
      <span class="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
        {{ heading }} ({{ items.length }})
      </span>
      <Button
        variant="outline"
        size="sm"
        v-bind="addButtonAttr ? { [addButtonAttr]: '' } : undefined"
        @click="add"
      >
        <IFluentAdd12Regular class="mr-1 size-3.5" />
        {{ addLabel }}
      </Button>
    </div>

    <div v-if="items.length > 0" class="flex max-h-48 flex-col gap-1.5 overflow-y-auto pr-0.5">
      <div
        v-for="(item, index) in items"
        :key="index"
        class="flex items-center justify-between gap-2 rounded-md border border-border bg-muted/40 p-1.5 text-xs"
      >
        <div class="flex min-w-0 flex-1 items-center gap-2">
          <button
            type="button"
            class="relative flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-sm border border-border bg-muted transition-opacity hover:opacity-80"
            :title="actionTitle"
            @click="emit('select', index)"
          >
            <slot name="thumbnail" :item :index />
          </button>
          <div class="min-w-0 flex-1">
            <p class="truncate font-medium text-foreground">
              {{ getTitle(item, index) }}
            </p>
            <p v-if="getSubtitle?.(item, index)" class="truncate text-xs text-muted-foreground">
              {{ getSubtitle?.(item, index) }}
            </p>
          </div>
        </div>

        <div class="flex shrink-0 items-center gap-1">
          <Button
            type="button"
            variant="ghost"
            size="icon"
            class="size-7"
            :disabled="index === 0"
            :title="$t('common.move_up')"
            @click="move(index, index - 1)"
          >
            <IFluentArrowUp24Regular class="size-3.5" />
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            class="size-7"
            :disabled="index === items.length - 1"
            :title="$t('common.move_down')"
            @click="move(index, index + 1)"
          >
            <IFluentArrowDown24Regular class="size-3.5" />
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            class="size-7"
            :title="actionTitle"
            @click="emit('select', index)"
          >
            <slot name="action-icon" :item :index />
          </Button>
          <Button
            v-if="items.length > 1"
            type="button"
            variant="ghost"
            size="icon"
            class="size-7 text-muted-foreground hover:text-destructive"
            :title="removeLabel"
            @click="remove(index)"
          >
            <IFluentDelete24Regular class="size-3.5" />
          </Button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts" generic="T">
import { trans as $t } from 'laravel-vue-i18n';
import IFluentAdd12Regular from '~icons/fluent/add12-regular';
import IFluentArrowDown24Regular from '~icons/fluent/arrow-down24-regular';
import IFluentArrowUp24Regular from '~icons/fluent/arrow-up24-regular';
import IFluentDelete24Regular from '~icons/fluent/delete24-regular';

import { Button } from '@/Components/ui/button';

import { moveItem, removeItem } from '../imageList';

const props = defineProps<{
  items: readonly T[];
  heading: string;
  addLabel: string;
  addButtonAttr?: string;
  removeLabel: string;
  actionTitle: string;
  createItem: () => T;
  getTitle: (item: T, index: number) => string;
  getSubtitle?: (item: T, index: number) => string | undefined;
}>();

const emit = defineEmits<{
  (e: 'update:items', value: T[]): void;
  (e: 'select', index: number): void;
}>();

function add(): void {
  emit('update:items', [...props.items, props.createItem()]);
}

function move(from: number, to: number): void {
  if (to < 0 || to >= props.items.length) return;
  emit('update:items', moveItem(props.items, from, to));
}

function remove(index: number): void {
  if (props.items.length <= 1) return;
  emit('update:items', removeItem(props.items, index));
}
</script>
