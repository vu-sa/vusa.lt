<template>
  <ConfirmDialog
    :open="confirmation !== null"
    :title="$t('archive.unarchive_title')"
    :description="confirmation?.message"
    :confirm-label="$t('archive.unarchive')"
    @update:open="!$event && (confirmation = null)"
    @confirm="emit('confirm')"
  />
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { ConfirmDialog } from '@/Components/Patterns';

import type { UnarchiveConfirmation } from './useUnarchive';

/** Asked before unarchiving a record whose work another one took over. */
const confirmation = defineModel<UnarchiveConfirmation | null>('confirmation', { required: true });
const emit = defineEmits<{ confirm: [] }>();
</script>
