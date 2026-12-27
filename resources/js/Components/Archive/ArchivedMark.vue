<template>
  <span class="inline-flex shrink-0 self-center" data-slot="archived-mark">
    <component :is="archivedStatus.icon" class="size-4" aria-hidden="true" />
    <span class="sr-only">{{ $t(archivedStatus.label) }}:</span>
  </span>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { archivedStatus } from '@/Constants/statusIcons';
</script>
