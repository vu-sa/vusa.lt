<template>
  <aside
    :class="[
      'hidden flex-col lg:flex',
      'sticky top-[var(--shell-chrome-height,0px)] self-start',
      'max-h-[calc(var(--shell-scroll-height,100svh)-var(--shell-chrome-height,0px))]',
    ]"
    data-slot="file-manager-sidebar"
  >
    <p class="px-5 pt-4 pb-2 text-2xs u-caps text-muted-foreground">
      {{ $t('files.ui.folders') }}
    </p>

    <ul
      class="min-h-0 flex-1 space-y-0.5 overflow-y-auto px-2 pb-3"
      :aria-label="$t('files.ui.folder_tree')"
    >
      <!-- eslint-disable-next-line vuejs-accessibility/no-static-element-interactions -->
      <li
        v-for="node in tree"
        :key="node.path"
        :class="[
          'flex items-center rounded-md pr-0.5 transition-colors',
          dropTarget === node.path && 'ring-1 ring-brand ring-inset',
          node.current || dropTarget === node.path ? 'bg-brand/10' : 'hover:bg-foreground/[0.05]',
        ]"
        @dragover.prevent.stop="dropTarget = acceptsFiles(node) ? node.path : null"
        @dragleave="handleDragLeave"
        @drop.prevent.stop="handleDrop($event, node)"
      >
        <button
          type="button"
          :aria-current="node.current ? 'location' : undefined"
          :style="{ paddingLeft: `${0.75 + node.depth * 0.875}rem` }"
          :class="[
            'flex min-h-9 min-w-0 flex-1 items-center gap-2 rounded-md pr-2 text-left text-sm focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring pointer-coarse:min-h-11',
            node.current ? 'font-semibold text-brand' : 'text-foreground',
          ]"
          @click="$emit('openFolder', node.path)"
        >
          <component
            :is="node.depth === 0 ? Home : node.current || node.ancestor ? FolderOpen : Folder"
            :class="['size-4 shrink-0', node.current ? 'text-brand' : 'text-muted-foreground']"
            aria-hidden="true"
          />
          <span class="truncate" :title="node.name">{{ node.name }}</span>
          <span v-if="node.items === 0" class="ml-auto shrink-0 text-xs text-muted-foreground">{{
            $t('files.ui.folder_empty_short')
          }}</span>
        </button>
        <ItemActionsMenu
          v-if="node.child && actionsFor"
          :label="node.name"
          v-bind="actionsFor(node)"
          trigger-class="text-muted-foreground"
          @select="$emit('folderAction', $event, node)"
        />
      </li>
    </ul>
  </aside>
</template>

<script setup lang="ts">
import { Folder, FolderOpen, Home } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import type { DirectoryEntry, ItemAction } from '../types';
import { relativeToRoot, ROOT_PATH } from '../utils';
import ItemActionsMenu from './ItemActionsMenu.vue';

interface TreeNode {
  path: string;
  name: string;
  depth: number;
  items?: number;
  current: boolean;
  ancestor: boolean;
  child: boolean;
}

const props = defineProps<{
  directories: DirectoryEntry[];
  currentPath: string;
  actionsFor?: (directory: Pick<DirectoryEntry, 'path' | 'name' | 'items'>) => {
    actions: ItemAction[];
    note?: string;
  };
  /** Dropping OS files onto a folder uploads them there. */
  acceptsDrop?: boolean;
}>();

const emit = defineEmits<{
  openFolder: [path: string];
  folderAction: [key: string, directory: Pick<DirectoryEntry, 'path' | 'name' | 'items'>];
  dropFiles: [files: File[], path: string];
}>();

const dropTarget = ref<string | null>(null);

/** Upload rights are known for the open folder and what is in it; a folder above may belong to another unit. */
const acceptsFiles = (node: TreeNode) => Boolean(props.acceptsDrop) && !node.ancestor;

function handleDragLeave(event: DragEvent) {
  if (!(event.currentTarget as HTMLElement).contains(event.relatedTarget as Node | null))
    dropTarget.value = null;
}

function handleDrop(event: DragEvent, node: TreeNode) {
  dropTarget.value = null;
  const files = Array.from(event.dataTransfer?.files ?? []);
  if (acceptsFiles(node) && files.length > 0) {
    emit('dropFiles', files, node.path);
  }
}

/** Root → each ancestor → the open folder → its subfolders, so every level up stays one click away. */
const tree = computed<TreeNode[]>(() => {
  const segments = relativeToRoot(props.currentPath).split('/').filter(Boolean);
  const chain: TreeNode[] = [
    {
      path: ROOT_PATH,
      name: $t('files.ui.root'),
      depth: 0,
      current: segments.length === 0,
      ancestor: segments.length > 0,
      child: false,
    },
  ];

  segments.forEach((segment, index) => {
    const isCurrent = index === segments.length - 1;
    chain.push({
      path: `${ROOT_PATH}/${segments.slice(0, index + 1).join('/')}`,
      name: segment,
      depth: index + 1,
      current: isCurrent,
      ancestor: !isCurrent,
      child: false,
    });
  });

  const childDepth = segments.length + 1;

  return [
    ...chain,
    ...props.directories.map((directory) => ({
      path: directory.path,
      name: directory.name,
      depth: childDepth,
      items: directory.items,
      current: false,
      ancestor: false,
      child: true,
    })),
  ];
});
</script>
