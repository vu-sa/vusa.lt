<template>
  <section
    v-if="directories.length > 0"
    class="border-b border-border"
    :aria-label="$t('files.ui.folders')"
    data-slot="folder-strip"
  >
    <ul class="divide-y divide-border/60">
      <!-- eslint-disable-next-line vuejs-accessibility/no-static-element-interactions -->
      <li
        v-for="directory in shownDirectories"
        :key="directory.path"
        :class="[
          'flex min-w-0 items-center pr-3 transition-colors',
          dropTarget === directory.path ? 'bg-brand/10' : 'hover:bg-foreground/[0.05]',
        ]"
        @dragover.prevent.stop="dropTarget = acceptsDrop ? directory.path : null"
        @dragleave="handleDragLeave"
        @drop.prevent.stop="handleDrop($event, directory)"
      >
        <button
          type="button"
          class="flex min-h-10 min-w-0 flex-1 items-center gap-2.5 px-4 text-left focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring pointer-coarse:min-h-11"
          @click="$emit('open', directory)"
        >
          <Folder class="size-4 shrink-0 text-brand" aria-hidden="true" />
          <span
            class="min-w-0 flex-1 truncate text-sm font-medium text-foreground"
            :title="directory.name"
            >{{ directory.name }}</span
          >
          <span
            v-if="directory.items !== undefined"
            class="shrink-0 text-xs text-muted-foreground tabular-nums"
          >
            <span class="sr-only">{{
              $t('files.ui.folder_items', { count: String(directory.items) })
            }}</span>
            <span aria-hidden="true">{{ directory.items }}</span>
          </span>
        </button>
        <ItemActionsMenu
          v-if="actionsFor"
          :label="directory.name"
          v-bind="actionsFor(directory)"
          @select="$emit('action', $event, directory)"
        />
      </li>
    </ul>
    <Button
      v-if="directories.length > SHOWN_FOLDERS && !expanded"
      variant="ghost"
      size="sm"
      voice="sentence"
      class="w-full justify-start rounded-none border-t border-border/60 px-4 text-sm"
      @click="expanded = true"
    >
      <ChevronDown class="size-4" aria-hidden="true" />
      {{ $t('files.ui.show_all_folders', { count: String(directories.length) }) }}
    </Button>
  </section>
</template>

<script setup lang="ts">
import { ChevronDown, Folder } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { Button } from '@/Components/ui/button';

import type { DirectoryEntry, ItemAction } from '../types';
import ItemActionsMenu from './ItemActionsMenu.vue';

type FolderLike = Pick<DirectoryEntry, 'path' | 'name' | 'items'>;

/** The open folder's subfolders, where there is no room for the sidebar tree: phones and the file selector. */
const props = defineProps<{
  directories: FolderLike[];
  /** Folder ⋯ menu; omitted in the picker, which only browses. */
  actionsFor?: (directory: FolderLike) => { actions: ItemAction[]; note?: string };
  /** Dropping OS files onto a folder uploads them there. */
  acceptsDrop?: boolean;
}>();

const emit = defineEmits<{
  open: [directory: FolderLike];
  action: [key: string, directory: FolderLike];
  drop: [directory: FolderLike, files: File[]];
}>();

/** The root holds ~50 folders, which would push every file out of sight. */
const SHOWN_FOLDERS = 6;

const expanded = ref(false);
const dropTarget = ref<string | null>(null);

watch(
  () => props.directories.map((directory) => directory.path).join('|'),
  () => {
    expanded.value = false;
  },
);

const shownDirectories = computed(() =>
  expanded.value ? props.directories : props.directories.slice(0, SHOWN_FOLDERS),
);

function handleDragLeave(event: DragEvent) {
  if (!(event.currentTarget as HTMLElement).contains(event.relatedTarget as Node | null))
    dropTarget.value = null;
}

function handleDrop(event: DragEvent, directory: FolderLike) {
  dropTarget.value = null;
  const files = Array.from(event.dataTransfer?.files ?? []);
  if (props.acceptsDrop && files.length > 0) {
    emit('drop', directory, files);
  }
}
</script>
