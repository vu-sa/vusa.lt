<template>
  <component
    :is="newTab ? 'a' : Link"
    :href
    :target="newTab ? '_blank' : undefined"
    :rel="newTab ? 'noopener noreferrer' : undefined"
  >
    <ExternalLink v-if="action" aria-hidden="true" />
    <slot />
  </component>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import { inject, ref } from 'vue';

import { previewNewTabKey } from './previewNavigation';

defineProps<{
  href: string;
  action?: boolean;
}>();

const newTab = inject(previewNewTabKey, ref(false));
</script>
