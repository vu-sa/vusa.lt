<template>
  <ConfirmDialog
    :open
    :title="$t('meetings.item.leave_unsaved.title')"
    :description="$t('meetings.item.leave_unsaved.body')"
    :cancel-label="$t('meetings.item.leave_unsaved.stay')"
    :confirm-label="$t('meetings.item.leave_unsaved.leave')"
    destructive
    @update:open="
      (value) => {
        if (!value) $emit('stay');
      }
    "
    @confirm="$emit('leave')"
  />
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { ConfirmDialog } from '@/Components/Patterns';

/** Asked when an answer could not be saved and the person is on their way out; see `useSaveBeforeLeaving`. */
defineProps<{ open: boolean }>();
defineEmits<{ stay: []; leave: [] }>();
</script>
