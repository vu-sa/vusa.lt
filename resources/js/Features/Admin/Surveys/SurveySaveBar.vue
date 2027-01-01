<template>
  <div
    v-if="isDirty || recentlySuccessful"
    class="sticky bottom-0 z-20 flex flex-wrap items-center justify-between gap-3 border-t border-border bg-background py-3"
    data-testid="questions-save-bar"
  >
    <div class="text-xs" role="status" aria-live="polite">
      <span
        v-if="isDirty"
        class="inline-flex items-center gap-1.5 font-medium text-status-attention"
        data-testid="questions-unsaved-indicator"
      >
        <span class="size-1.5 bg-status-attention" aria-hidden="true" />
        {{ $t('surveys.editor.unsaved') }}
      </span>
      <span
        v-else-if="recentlySuccessful"
        class="inline-flex items-center gap-1.5 text-status-success"
      >
        <Check class="size-3.5" aria-hidden="true" />
        {{ savedLabel ?? $t('surveys.editor.saved') }}
      </span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <Button
        v-if="isDirty"
        type="button"
        variant="ghost"
        size="sm"
        voice="sentence"
        :disabled="processing"
        data-testid="discard-questions"
        @click="emit('discard')"
      >
        {{ $t('surveys.actions.discard_changes') }}
      </Button>

      <Button
        v-if="isDirty"
        type="button"
        variant="outline"
        voice="sentence"
        :disabled="processing"
        data-testid="save-questions"
        @click="emit('save')"
      >
        <Loader2 v-if="processing" class="size-4 animate-spin" aria-hidden="true" />
        <Save v-else class="size-4" aria-hidden="true" />
        {{ saveLabel ?? $t('surveys.actions.save_questions') }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Check, Loader2, Save } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { Button } from '@/Components/ui/button';

defineProps<{
  isDirty: boolean;
  processing: boolean;
  recentlySuccessful: boolean;
  saveLabel?: string;
  savedLabel?: string;
}>();

const emit = defineEmits<{
  discard: [];
  save: [];
}>();
</script>
