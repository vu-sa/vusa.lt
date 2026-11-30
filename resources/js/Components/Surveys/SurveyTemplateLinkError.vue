<template>
  <div
    class="flex flex-wrap items-center justify-between gap-2 border-l-2 border-status-danger bg-status-danger-surface px-3 py-2.5 text-xs text-foreground"
    role="alert"
    data-testid="template-link-error"
  >
    <span>{{ message }}</span>
    <Button
      v-if="canUnlink"
      type="button"
      variant="outline"
      size="sm"
      voice="sentence"
      data-testid="unlink-template"
      @click="emit('unlink')"
    >
      {{ $t('surveys.actions.unlink_template') }}
    </Button>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { Button } from '@/Components/ui/button';

defineProps<{
  message: string;
  canUnlink: boolean;
}>();

const emit = defineEmits<{
  unlink: [];
}>();
</script>
