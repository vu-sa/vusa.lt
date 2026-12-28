<template>
  <span
    v-if="status !== 'idle'"
    class="inline-flex items-center gap-1.5 text-sm text-muted-foreground"
    aria-live="polite"
    data-slot="save-status"
  >
    <template v-if="status === 'saving'">
      <Loader2 class="size-3.5 animate-spin" aria-hidden="true" /><span class="max-sm:sr-only">{{
        $t('common.saving')
      }}</span>
    </template>
    <template v-else-if="status === 'failed'">
      <CircleAlert class="size-3.5 text-destructive" aria-hidden="true" /><span
        class="text-destructive"
        >{{ $t('Neišsaugota') }}</span
      >
      <button
        type="button"
        class="relative text-foreground underline underline-offset-4 u-touch"
        data-testid="save-retry"
        @click="$emit('retry')"
      >
        {{ $t('common.try_again') }}
      </button>
    </template>
    <template v-else-if="status === 'dirty'">
      <span class="size-1.5 bg-status-attention" aria-hidden="true" /><span
        class="text-status-attention max-sm:sr-only"
        >{{ $t('Neišsaugota') }}</span
      >
    </template>
    <template v-else>
      <Check class="size-3.5 text-status-success" aria-hidden="true" /><span
        class="text-status-success max-sm:sr-only"
        >{{ $t('Įrašyta') }}</span
      >
    </template>
  </span>
</template>

<script setup lang="ts">
import { Check, CircleAlert, Loader2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import type { SaveStatus } from '@/Composables/useAgendaItemAutosave';

/** How the autosave is doing. Only a refused save asks for something, so only that one keeps its words on a phone. */
defineProps<{ status: SaveStatus }>();
defineEmits<{ retry: [] }>();
</script>
