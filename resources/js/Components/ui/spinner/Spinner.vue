<template>
  <Loader2Icon
    role="status"
    :aria-label="$t('common.loading')"
    :class="cn('size-4 animate-spin', props.class)"
  />
</template>

<script setup lang="ts">
import { Loader2Icon } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import type { HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();
</script>
