<template>
  <div class="flex items-center justify-between gap-4 py-3 text-left">
    <dt class="w-32 shrink-0 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
      {{ label }}
    </dt>
    <!-- The button lives inside the dd: a <dl> may only hold dt/dd groups. -->
    <dd class="flex min-w-0 flex-1 items-center justify-end gap-3 text-right">
      <span class="min-w-0 truncate text-sm font-semibold text-foreground">{{ value || '—' }}</span>
      <Button
        v-if="editable"
        variant="ghost"
        size="sm"
        class="h-7 shrink-0 px-2 text-xs font-semibold tracking-wide text-brand uppercase hover:bg-brand/10 hover:text-brand"
        @click="emit('edit')"
      >
        {{ $t('common.change') }}
      </Button>
    </dd>
  </div>
</template>

<script setup lang="ts">
import { Button } from '@/Components/ui/button';

withDefaults(
  defineProps<{
    label: string;
    value?: string;
    /** False when the screen that owns this value was skipped and cannot be revisited. */
    editable?: boolean;
  }>(),
  {
    editable: true,
  },
);

const emit = defineEmits<(e: 'edit') => void>();
</script>
