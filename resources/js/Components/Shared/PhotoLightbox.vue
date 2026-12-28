<template>
  <VueEasyLightbox
    v-if="mounted && images.length"
    teleport="body"
    :visible="index !== null"
    :imgs="images"
    :index="index ?? 0"
    rotate-disabled
    scroll-disabled
    loop
    @hide="close"
  >
    <template #close-btn="{ close: hide }">
      <button
        ref="closeButton"
        type="button"
        class="btn__close"
        :aria-label="$t('common.close')"
        @click="hide"
      >
        <X class="size-6" aria-hidden="true" />
      </button>
    </template>
  </VueEasyLightbox>
</template>

<script setup lang="ts">
import { X } from '@lucide/vue';
import { useMounted } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { nextTick, ref } from 'vue';
import VueEasyLightbox from 'vue-easy-lightbox';

/** Full-screen photos; focus moves in and back to the button that opened it. Not inside a modal dialog, which blocks presses on `body`. */
defineProps<{ images: (string | { src: string; title?: string; alt?: string })[] }>();

const mounted = useMounted();
const index = ref<number | null>(null);
const closeButton = ref<HTMLButtonElement | null>(null);
let trigger: HTMLElement | null = null;

function open(at: number, event: MouseEvent): void {
  trigger = event.currentTarget instanceof HTMLElement ? event.currentTarget : null;
  index.value = at;
  void nextTick(() => closeButton.value?.focus());
}

function close(): void {
  index.value = null;
  trigger?.focus();
  trigger = null;
}

defineExpose({ open });
</script>
