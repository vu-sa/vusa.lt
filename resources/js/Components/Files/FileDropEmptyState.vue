<template>
  <EmptyState
    v-if="canUpload"
    ref="dropTarget"
    :title
    :description
    :icon="Upload"
    :class="[
      'border-dashed transition-colors',
      defaultAction && 'cursor-pointer',
      isOverDropZone
        ? 'border-brand bg-brand/10 ring-2 ring-brand/30'
        : 'border-muted-foreground/50',
    ]"
    data-slot="file-drop-empty-state"
    :data-drag-over="isOverDropZone || undefined"
    @click="openDefault"
    @drop.stop
  >
    <template v-if="actions.length" #action>
      <Button
        v-for="action in actions"
        :key="action.key"
        type="button"
        :variant="action.primary && !quiet ? 'brand' : 'outline'"
        size="sm"
        @click.stop="emit('action', action.key)"
      >
        <component :is="action.icon" v-if="action.icon" class="size-4" aria-hidden="true" />
        {{ action.label }}
      </Button>
    </template>
  </EmptyState>
  <EmptyState v-else :title :description />
</template>

<script setup lang="ts">
import { Upload } from '@lucide/vue';
import { useDropZone } from '@vueuse/core';
import { computed, inject, ref, useTemplateRef, type Component } from 'vue';

import { EmptyState } from '@/Components/Patterns';
import { QUIET_EMPTY_STATE_KEY } from '@/Components/Patterns/emptyState';
import { Button } from '@/Components/ui/button';

export interface FileDropAction {
  key: string;
  label: string;
  icon?: Component;
  primary?: boolean;
}

const props = defineProps<{
  title: string;
  description?: string;
  canUpload: boolean;
  actions: FileDropAction[];
}>();

const emit = defineEmits<{
  action: [key: string];
  files: [files: File[]];
}>();

const quiet = inject(QUIET_EMPTY_STATE_KEY, ref(false));
const dropTarget = useTemplateRef<InstanceType<typeof EmptyState>>('dropTarget');
const dropElement = computed(() => dropTarget.value?.$el as HTMLElement | undefined);
const defaultAction = computed(
  () => props.actions.find((action) => action.primary) ?? props.actions[0],
);

const { isOverDropZone } = useDropZone(dropElement, {
  onDrop: (files) => {
    if (props.canUpload && files?.length) emit('files', files);
  },
  multiple: true,
});

function openDefault(): void {
  if (defaultAction.value) emit('action', defaultAction.value.key);
}
</script>
