<template>
  <div class="space-y-3" data-slot="change-summary">
    <Alert
      v-for="group in groups"
      :key="group.title"
      :variant="group.variant"
      :icon="group.icon"
      role="note"
    >
      <AlertTitle>{{ group.title }}</AlertTitle>
      <AlertDescription>
        <ul class="list-disc space-y-1 pl-4">
          <li v-for="item in group.items" :key="item">
            {{ item }}
          </li>
        </ul>
      </AlertDescription>
    </Alert>
    <DocsLink v-if="docsHref" :href="docsHref" />
  </div>
</template>

<script setup lang="ts">
import { Equal, TriangleAlert } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { Alert, AlertDescription, AlertTitle } from '@/Components/ui/alert';

import DocsLink from './DocsLink.vue';

/** What an action changes and what it leaves alone, where its name could suggest more than it does. */
const props = defineProps<{
  changes: string[];
  stays: string[];
  /** Take it from `useDocsHref()`. */
  docsHref?: string;
}>();

const groups = computed(() => [
  {
    title: $t('forms.change_summary.changes'),
    variant: 'attention' as const,
    icon: TriangleAlert,
    items: props.changes,
  },
  {
    title: $t('forms.change_summary.stays'),
    variant: 'default' as const,
    icon: Equal,
    items: props.stays,
  },
]);
</script>
