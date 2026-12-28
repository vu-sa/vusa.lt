<template>
  <button
    type="button"
    class="flex shrink-0 items-center justify-center text-muted-foreground transition-colors u-touch hover:text-foreground"
    :class="{ 'text-foreground': pinned }"
    :aria-pressed="pinned"
    :aria-label="pinned ? $t('shell.palette.unpin') : $t('shell.palette.pin')"
    :title="pinned ? $t('shell.palette.unpin') : $t('shell.palette.pin')"
    @click.stop="emit('toggle')"
  >
    <Star class="size-4" :fill="pinned ? 'currentColor' : 'none'" />
  </button>
</template>

<script setup lang="ts">
import { Star } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

defineProps<{ pinned: boolean }>();

const emit = defineEmits<{ toggle: [] }>();
</script>
