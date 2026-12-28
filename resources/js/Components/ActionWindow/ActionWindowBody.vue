<template>
  <!-- flex-1, not h-full: the dialog gets its height from min-height, and a
       percentage height against that resolves to auto. -->
  <div data-slot="action-window-body" class="flex min-h-0 flex-1 flex-col">
    <ActionWindowHeader
      :identity
      :progress
      :review="isReview"
      :can-go-back
      @back="back"
      @close="close"
    />

    <!-- flex, not just flex-1: the screen's sticky footer needs a parent whose height
         is resolved, or `h-full` on it collapses to its content. -->
    <div class="flex min-h-0 flex-1 flex-col">
      <FadeTransition mode="out-in">
        <component :is="screen" :key="screenKey" :params="current.params" />
      </FadeTransition>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import FadeTransition from '@/Components/Shared/FadeTransition.vue';
import { useActionWindow } from '@/Composables/useActionWindow';

import ActionWindowHeader from './ActionWindowHeader.vue';
import { ACTION_WINDOW_SCREENS, flowIdentity, flowProgress } from './screenRegistry';

const { stack, current, screenKey, canGoBack, back, close, skippedScreens } = useActionWindow();

const screen = computed(() => ACTION_WINDOW_SCREENS[current.value.id]);

// A screen opened from the review to change one answer is an amendment, not progress —
// showing "2 of 5" there would claim the user had gone backwards.
const progress = computed(() =>
  current.value.params?.returnTo
    ? null
    : flowProgress(
        current.value.id,
        stack.map((frame) => frame.id),
        skippedScreens.value,
      ),
);

const isReview = computed(() => current.value.id.endsWith('.review'));

const identity = computed(() => flowIdentity(current.value.id));
</script>
