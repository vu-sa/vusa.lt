<template>
  <ul class="max-w-2xl divide-y divide-border border-y border-border">
    <li v-for="link in links" :key="link.href">
      <a
        :href="link.href"
        target="_blank"
        rel="noopener noreferrer"
        class="flex min-h-11 items-center gap-3 py-2 text-sm font-medium text-brand underline-offset-4 hover:underline"
      >
        <Download class="size-4 shrink-0" aria-hidden="true" />
        <span class="min-w-0 flex-1">{{ link.label }}</span>
        <span class="shrink-0 text-xs font-normal text-muted-foreground">{{ link.format }}</span>
      </a>
    </li>
  </ul>
</template>

<script setup lang="ts">
import { Download } from '@lucide/vue';

defineProps<{ links: { href: string; label: string; format: string }[] }>();
</script>
