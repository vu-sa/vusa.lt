<template>
  <ImageSelector v-model:show-modal="showImage" @submit="commands.insertImage" />
  <ImageSelector
    v-model:show-modal="showVideo"
    selection-type="video"
    @submit="(video) => commands.insertVideo(video.src)"
  />
  <TiptapYoutubeButton v-model:open="showYoutube" @submit="commands.insertYoutube" />
</template>

<script setup lang="ts">
import type { Editor } from '@tiptap/core';
import { ref } from 'vue';

import { useTiptapCommands } from './composables/useTiptapCommands';
import ImageSelector from './ImageSelector.vue';
import type { InsertDialog } from './slashMenu';
import TiptapYoutubeButton from './TiptapYoutubeButton.vue';

const props = defineProps<{ editor: Editor }>();

const commands = useTiptapCommands(() => props.editor);

const showImage = ref(false);
const showVideo = ref(false);
const showYoutube = ref(false);
const flags = { image: showImage, video: showVideo, youtube: showYoutube };

/** Waits for the menu to close and hand focus back before a dialog claims it. */
function open(dialog: InsertDialog): void {
  setTimeout(() => {
    flags[dialog].value = true;
  });
}

defineExpose({ open });
</script>
