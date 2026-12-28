<template>
  <span ref="target">{{ displayNumber }}{{ showPlus ? '+' : '' }}</span>
</template>

<script setup lang="ts">
import { useIntersectionObserver, useTransition, TransitionPresets } from '@vueuse/core';
import { computed, inject, ref, useTemplateRef, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';

import { STATIC_PREVIEW_KEY } from '../Editor/staticPreview';

const props = defineProps<{
  endNumber: number;
  showPlus?: boolean;
}>();

const target = useTemplateRef('target');
const targetIsVisible = ref(false);
const source = ref(0);
const { isReducedMotion } = useAccessibilityPreferences();
const isStatic = inject(STATIC_PREVIEW_KEY, false);

const output = useTransition(source, {
  duration: 2000,
  transition: TransitionPresets.easeOutCubic,
  disabled: isReducedMotion,
});

const displayNumber = computed(() =>
  Math.round(isStatic || isReducedMotion.value ? props.endNumber : output.value),
);

// run the animation only once on intersection
const { stop } = useIntersectionObserver(target, ([{ isIntersecting }]) => {
  if (isIntersecting) {
    stop();
    targetIsVisible.value = true;
  }
});

watch([targetIsVisible, () => props.endNumber], ([isVisible, endNumber]) => {
  if (isVisible) {
    source.value = endNumber;
  }
});
</script>
