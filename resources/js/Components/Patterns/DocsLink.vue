<template>
  <a
    :href
    target="_blank"
    rel="noopener noreferrer"
    class="inline-flex items-center gap-1.5 text-sm text-muted-foreground underline underline-offset-4 transition-colors hover:text-foreground pointer-coarse:min-h-11"
  >
    <span>{{ label || $t('Plačiau dokumentacijoje') }}</span>
    <ExternalLink class="size-3.5" aria-hidden="true" />
  </a>
</template>

<script setup lang="ts">
import { ExternalLink } from '@lucide/vue';

/** Take `href` from `useDocsHref()`. */
defineProps<{ href: string; label?: string }>();
</script>
