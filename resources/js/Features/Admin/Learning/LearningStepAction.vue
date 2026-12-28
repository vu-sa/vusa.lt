<template>
  <Button
    v-if="recordsMeeting"
    type="button"
    v-bind="look"
    size="sm"
    class="min-w-0"
    data-slot="learning-step-action"
    @click="open({ flow: 'meeting.create' })"
  >
    <span class="min-w-0 truncate">{{ label }}</span>
  </Button>
  <component
    :is="opensElsewhere ? 'a' : Link"
    v-else-if="href"
    :href
    :target="opensElsewhere ? '_blank' : undefined"
    :rel="opensElsewhere ? 'noopener noreferrer' : undefined"
    :class="[buttonVariants({ ...look, size: 'sm' }), 'min-w-0']"
    :data-importance="step.importance"
    data-slot="learning-step-action"
  >
    <span class="min-w-0 truncate">{{ label }}</span>
    <component
      :is="opensElsewhere ? ArrowUpRight : ArrowRight"
      class="size-4 shrink-0"
      aria-hidden="true"
    />
  </component>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, ArrowUpRight } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { Button, buttonVariants } from '@/Components/ui/button';
import { useActionWindow } from '@/Composables/useActionWindow';
import { LearningImportance } from '@/Types/enums';
import type { LearningStepData, KnowledgeItemData, SelfLearnedItemData } from '@/Types/learning';
import { safeHref } from '@/Utils/safeHref';

const props = defineProps<{
  step: LearningStepData | KnowledgeItemData | SelfLearnedItemData;
  /** On the step's own page its widgets are already in view, so a link to them is left out. */
  onStepPage?: boolean;
}>();
const { open } = useActionWindow();
/** Steps whose controls (install, browser permission) live on the step page. */
const WIDGET_STEPS = ['install_app', 'browser_push'];
const isDocument = computed(() => 'source' in props.step);
const sourceHref = computed(() =>
  'source' in props.step ? safeHref(props.step.source?.url) : null,
);
// An article without a document is read on its own page.
const href = computed(() => {
  if (isDocument.value) return sourceHref.value ?? route('knowledgeItems.show', props.step.id);
  if (!props.onStepPage && 'key' in props.step && WIDGET_STEPS.includes(props.step.key ?? ''))
    return route('learningSteps.show', props.step.id);
  return safeHref('actionUrl' in props.step ? props.step.actionUrl : null);
});
const recordsMeeting = computed(() => 'recordsMeeting' in props.step && props.step.recordsMeeting);
const label = computed(() => {
  if (isDocument.value) return $t('learning.path.read_document');
  return ('actionLabel' in props.step ? props.step.actionLabel : null) || $t('common.open');
});
// Documents and other sites open in a new tab (↗); platform pages stay in the app (→).
const opensElsewhere = computed(() => {
  if (isDocument.value) return Boolean(sourceHref.value);
  if (!href.value || typeof window === 'undefined') return false;
  return new URL(href.value, window.location.origin).origin !== window.location.origin;
});

const isResolved = computed(() => props.step.state === 'done' || props.step.state === 'skipped');
// Importance sets the weight until the step is done: essential is the brand fill, recommended an outline, the rest plain.
const look = computed(() => {
  if (!isResolved.value && props.step.importance === LearningImportance.Essential)
    return { variant: 'brand', voice: 'sentence' } as const;
  if (!isResolved.value && props.step.importance === LearningImportance.Recommended)
    return { variant: 'outline', voice: 'sentence' } as const;
  return { variant: 'ghost', voice: 'sentence' } as const;
});
</script>
