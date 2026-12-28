<template>
  <!-- Floating feedback button positioned at text selection. After mount only: SSR drops
       teleported markup, so hydrating a body teleport eats <body>'s first node. -->
  <Teleport v-if="mounted" to="body">
    <Transition
      enter-active-class="transition-opacity duration-200"
      leave-active-class="transition-opacity duration-200"
      enter-from-class="opacity-0"
      leave-to-class="opacity-0"
    >
      <div
        v-if="showPopover"
        class="fixed z-50 -translate-x-1/2 -translate-y-full"
        :style="{ left: `${coordinates.x}px`, top: `${coordinates.y}px` }"
      >
        <Button
          variant="brand"
          size="icon"
          :aria-label="$t('feedback.button_label')"
          @click="handleFeedbackClick"
        >
          <IFluentPersonFeedback24Filled />
        </Button>
      </div>
    </Transition>
  </Teleport>

  <Dialog :open="showModal" @update:open="(val) => !val && handleModalClose()">
    <DialogContent class="sm:max-w-md">
      <DialogHeader>
        <DialogTitle>{{ $t('feedback.title') }}</DialogTitle>
        <DialogDescription>
          {{ $t('feedback.description') }}
        </DialogDescription>
      </DialogHeader>
      <div>
        <p class="mb-4 text-xs text-muted-foreground">
          {{ textInQuestion }}
        </p>
        <Textarea
          v-model="feedback"
          rows="4"
          maxlength="5000"
          :aria-label="$t('feedback.title')"
          :placeholder="$t('feedback.placeholder')"
        />
      </div>
      <DialogFooter>
        <Button variant="brand" :disabled="loading" @click="handleSend">
          <Spinner v-if="loading" />
          <IFluentSend24Filled v-else />
          {{ $t('Siųsti') }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { useMounted, useMousePressed, useTextSelection } from '@vueuse/core';
import { trans } from 'laravel-vue-i18n';
import { ref, watch } from 'vue';

import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { Spinner } from '@/Components/ui/spinner';
import { Textarea } from '@/Components/ui/textarea';
import { useToasts } from '@/Composables/useToasts';

const mounted = useMounted();
const toasts = useToasts();
const showPopover = ref(false);
const showModal = ref(false);
const loading = ref(false);

const selectionState = useTextSelection();
const mousePressed = useMousePressed();

const textInQuestion = ref('');
const feedback = ref('');

const coordinates = ref({
  x: typeof window === 'undefined' ? 0 : window.innerWidth / 2,
  y: typeof window === 'undefined' ? 0 : window.innerHeight / 2,
});

watch(mousePressed.pressed, (value) => {
  if (selectionState.text.value !== '' && value === false) {
    const rect = selectionState.rects.value?.[0];
    // Sometimes the feedback button jumps to the top left corner, so we need to check if it's not there
    if (rect && rect.x !== 0 && rect.y !== 0 && showModal.value === false) {
      coordinates.value = {
        x: rect.x + rect.width / 2,
        y: rect.y,
      };
      showPopover.value = true;
    }
  } else if (selectionState.text.value === '') {
    showPopover.value = false;
  }
});

function handleFeedbackClick() {
  textInQuestion.value = selectionState.text.value.slice(0, 2000);

  showModal.value = true;
  showPopover.value = false;
}

function handleModalClose() {
  showModal.value = false;

  setTimeout(() => {
    textInQuestion.value = '';
  }, 300);
}

function handleSend() {
  loading.value = true;

  router.post(
    route('feedback.send'),
    {
      selectedText: textInQuestion.value,
      feedback: feedback.value,
      href: window.location.href,
    },
    {
      preserveScroll: true,
      onHttpException: (response) => {
        if (response.status === 429) {
          toasts.error(trans('Too Many Requests'));

          return false;
        }
      },
      onFinish: () => {
        loading.value = false;
      },
      onSuccess: () => {
        showModal.value = false;
        feedback.value = '';
        // Flash message will be handled automatically by the layout's useToasts
      },
    },
  );
}
</script>
