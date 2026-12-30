<template>
  <Teleport v-if="subview && open && subview.host.value" :to="subview.host.value">
    <div class="flex h-full min-h-0 flex-col" data-testid="person-photo-picker">
      <div class="flex items-center gap-2 border-b border-border py-3 pr-14 pl-3">
        <Button
          ref="backButton"
          type="button"
          variant="ghost"
          size="icon"
          class="pointer-coarse:size-11"
          :aria-label="$t('common.back')"
          @click="goBack"
        >
          <ArrowLeft class="size-4" aria-hidden="true" />
        </Button>
        <h2 class="text-lg font-semibold tracking-tight">{{ title }}</h2>
      </div>
      <PersonPhotoChooser
        ref="chooserView"
        v-bind="chooser"
        @select="emit('select', $event)"
        @cancel="close"
      />
    </div>
  </Teleport>
  <Dialog v-else-if="!subview" v-model:open="open">
    <DialogContent
      class="flex max-h-[calc(100dvh-2rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-2xl"
      close-at="corner"
      @escape-key-down="stepBackFirst"
      data-testid="person-photo-picker"
    >
      <DialogHeader
        class="min-h-13 justify-center gap-1 border-b border-border px-4 py-3 pr-12 text-left sm:px-6"
      >
        <DialogTitle>{{ title }}</DialogTitle>
        <DialogDescription :class="!description && 'sr-only'">
          {{ description ?? $t('person_photos.choose') }}
        </DialogDescription>
      </DialogHeader>
      <PersonPhotoChooser
        :key="openings"
        ref="chooserView"
        v-bind="chooser"
        @select="emit('select', $event)"
        @cancel="close"
      />
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { ArrowLeft } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';

import PersonPhotoChooser from '@/Components/AdminForms/PersonPhotoChooser.vue';
import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { useSheetSubview } from '@/Composables/useSheetSubview';
import type { ImageData } from '@/Types/media';

const props = defineProps<{
  title: string;
  description?: string;
  userId: string | null;
  image: ImageData | null;
  /** What choosing no photo means here, e.g. „Naudoti profilio nuotrauką“. */
  clearLabel: string;
  storeUploads?: boolean;
  processing?: boolean;
  error?: string;
}>();

const emit = defineEmits<{ select: [image: ImageData | null] }>();

const open = defineModel<boolean>('open', { default: false });

const chooser = computed(() => ({
  userId: props.userId,
  image: props.image,
  clearLabel: props.clearLabel,
  storeUploads: props.storeUploads,
  processing: props.processing,
  error: props.error,
}));

const close = () => {
  open.value = false;
};

const chooserView = useTemplateRef<InstanceType<typeof PersonPhotoChooser>>('chooserView');
/** Reopening before the closing animation ends must not bring back the previous choice. */
const openings = ref(0);

const goBack = () => {
  if (!chooserView.value?.stepBack()) close();
};

const stepBackFirst = (event: Event) => {
  if (chooserView.value?.stepBack()) event.preventDefault();
};

const subview = useSheetSubview();
const backButton = useTemplateRef<InstanceType<typeof Button>>('backButton');
let opener: HTMLElement | null = null;

watch(open, async (isOpen) => {
  if (isOpen) openings.value++;
  if (!subview) return;
  if (isOpen) {
    opener = document.activeElement as HTMLElement | null;
    subview.show(goBack);
  } else {
    subview.release();
  }
  await nextTick();
  if (isOpen) (backButton.value?.$el as HTMLElement | undefined)?.focus();
  else opener?.focus();
});
</script>
