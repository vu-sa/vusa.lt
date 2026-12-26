<template>
  <div v-if="hasMore" class="flex justify-center" data-slot="load-more">
    <Button variant="outline" size="lg" :voice :disabled="loading" @click="emit('load')">
      <slot v-if="loading" name="spinner" />
      {{ label ?? $t('common.show_more') }}
    </Button>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { Button, type ButtonVariants } from '@/Components/ui/button';

defineProps<{
  hasMore: boolean;
  loading?: boolean;
  label?: string;
  voice?: ButtonVariants['voice'];
}>();

const emit = defineEmits<{
  load: [];
}>();
</script>
