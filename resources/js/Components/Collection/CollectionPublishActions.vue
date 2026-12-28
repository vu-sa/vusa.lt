<template>
  <Button
    v-if="canPublish"
    :disabled="pending"
    variant="outline"
    size="sm"
    data-slot="collection-publish"
    @click="emit('publish')"
  >
    <Eye aria-hidden="true" />
    {{ $t('Paskelbti') }}
  </Button>
  <Button
    v-if="canDraft"
    :disabled="pending"
    variant="outline"
    size="sm"
    data-slot="collection-draft"
    @click="emit('draft')"
  >
    <FilePenLine aria-hidden="true" />
    {{ $t('Į juodraščius') }}
  </Button>
  <Button
    v-if="canDelete"
    :disabled="pending"
    variant="destructive"
    size="sm"
    data-slot="collection-delete"
    @click="emit('delete')"
  >
    <Trash2 aria-hidden="true" />
    {{ $t('common.delete') }}
  </Button>
</template>

<script setup lang="ts">
import { Eye, FilePenLine, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { Button } from '@/Components/ui/button';

/** The selection bar's publishing actions; a status every selected row already has is not offered. */
withDefaults(
  defineProps<{
    pending?: boolean;
    canPublish: boolean;
    canDraft: boolean;
    canDelete?: boolean;
  }>(),
  { canDelete: true },
);

const emit = defineEmits<{
  publish: [];
  draft: [];
  delete: [];
}>();
</script>
