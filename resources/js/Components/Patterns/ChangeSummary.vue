<template>
  <div class="space-y-4 rounded-md border border-border px-4 py-3 text-sm" data-slot="change-summary">
    <section v-for="group in groups" :key="group.title">
      <h3 class="text-sm font-semibold text-foreground">
        {{ group.title }}
      </h3>
      <ul class="mt-1.5 space-y-1.5 text-muted-foreground">
        <li v-for="item in group.items" :key="item" class="flex items-start gap-2">
          <component :is="group.icon" class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
          <span class="min-w-0">{{ item }}</span>
        </li>
      </ul>
    </section>
    <DocsLink v-if="docsHref" :href="docsHref" />
  </div>
</template>

<script setup lang="ts">
import { ArrowRight, Equal } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import DocsLink from './DocsLink.vue';

/** What an action changes and what it leaves alone, where its name could suggest more than it does. */
const props = defineProps<{
  changes: string[];
  stays: string[];
  /** Take it from `useDocsHref()`. */
  docsHref?: string;
}>();

const groups = computed(() => [
  { title: $t('forms.change_summary.changes'), icon: ArrowRight, items: props.changes },
  { title: $t('forms.change_summary.stays'), icon: Equal, items: props.stays },
]);
</script>
