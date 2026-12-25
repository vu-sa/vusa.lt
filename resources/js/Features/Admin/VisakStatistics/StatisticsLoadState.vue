<template>
  <div v-if="failed" class="flex flex-wrap items-center gap-3 py-4">
    <p role="alert" class="text-sm text-status-danger">
      {{ $t('common.request_failed') }}
    </p>
    <Button variant="outline" voice="sentence" @click="$emit('retry')">
      {{ $t('visak.gantt.retry') }}
    </Button>
  </div>
  <Skeleton v-else class="min-h-32" role="status" :aria-label="$t('Įkeliama...')" />
</template>

<script setup lang="ts">
import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';

defineProps<{ failed: boolean }>();
defineEmits<{ retry: [] }>();
</script>
