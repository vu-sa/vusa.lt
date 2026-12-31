<template>
  <RecordAlert tone="danger" role="alert" data-testid="template-link-error">
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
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
  </RecordAlert>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { RecordAlert } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';

defineProps<{
  message: string;
  canUnlink: boolean;
}>();

const emit = defineEmits<{
  unlink: [];
}>();
</script>
