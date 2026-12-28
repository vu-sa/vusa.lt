<template>
  <Badge v-if="label" variant="outline" data-slot="purpose-chip">
    <Compass class="size-3" aria-hidden="true" />{{ label }}
  </Badge>
  <span v-else-if="showAccess" class="text-xs text-muted-foreground">{{
    $t('responsibilities.index.access_only')
  }}</span>
</template>

<script setup lang="ts">
import { Compass } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { Badge } from '@/Components/ui/badge';

/** Marks the few responsibilities the app finds people by; the rest only grant permissions. */
defineProps<{
  label: string | null;
  /** Say "Prieiga" for a responsibility without a purpose instead of rendering nothing. */
  showAccess?: boolean;
}>();
</script>
