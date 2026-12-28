<template>
  <div class="space-y-5">
    <WikiProse
      v-if="step.description"
      :html="step.description"
      :pages="linkedPages"
      prose-class="max-w-prose text-foreground [&_iframe]:aspect-video [&_iframe]:h-auto [&_iframe]:w-full"
      data-slot="step-description"
    />

    <LearningCoordinators v-if="step.key === 'meet_coordinator'" :coordinators />
    <InstallationInstructions v-if="!readonly && step.key === 'install_app'" />
    <BrowserNotificationSetup v-if="!readonly && step.key === 'browser_push'" />
  </div>
</template>

<script setup lang="ts">
import WikiProse from '@/Features/Admin/Knowledge/WikiProse.vue';
import type { LearningCoordinator, LearningStepData, WikiPageSummary } from '@/Types/learning';

import BrowserNotificationSetup from './BrowserNotificationSetup.vue';
import InstallationInstructions from './InstallationInstructions.vue';
import LearningCoordinators from './LearningCoordinators.vue';

withDefaults(
  defineProps<{
    step: LearningStepData;
    readonly?: boolean;
    coordinators?: LearningCoordinator[];
    linkedPages?: Record<string, WikiPageSummary>;
  }>(),
  { coordinators: () => [], linkedPages: () => ({}) },
);
</script>
