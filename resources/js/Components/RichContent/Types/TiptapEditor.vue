<!--
  RichContent TiptapEditor Wrapper

  This component wraps the unified TiptapEditor for the rich content system.
  It provides a full-featured editor for content blocks.
-->
<template>
  <TiptapEditor v-model="modelValue!" preset="full" />
</template>

<script setup lang="ts">
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import type { Tiptap } from '@/Types/contentParts';

const modelValue = defineModel<Tiptap['json_content'] | null>();
</script>
