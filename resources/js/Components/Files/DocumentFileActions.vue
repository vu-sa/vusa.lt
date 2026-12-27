<template>
  <CollectionRowActions :actions @select="select" />
</template>

<script setup lang="ts">
import { computed } from 'vue';

import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';

import { documentFileActions } from './documentFileActions';
import type { DocumentFolderRow } from './types';

const props = defineProps<{
  file: DocumentFolderRow;
}>();

const emit = defineEmits<{
  delete: [file: DocumentFolderRow];
  title: [file: DocumentFolderRow];
}>();

const actions = computed(() => documentFileActions(props.file));

function select(key: string): void {
  if (key === 'delete') emit('delete', props.file);
  if (key === 'title') emit('title', props.file);
}
</script>
