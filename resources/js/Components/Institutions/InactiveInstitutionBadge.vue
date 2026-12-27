<template>
  <span
    v-if="isInactive && iconOnly"
    :title="$t(inactiveInstitutionStatus.label)"
    class="inline-flex shrink-0 items-center text-muted-foreground"
    data-slot="inactive-institution-icon"
  >
    <component :is="inactiveInstitutionStatus.icon" class="size-3.5 shrink-0" aria-hidden="true" />
    <span class="sr-only">{{ $t(inactiveInstitutionStatus.label) }}</span>
  </span>
  <StatusBadge v-else-if="isInactive" :status="inactiveInstitutionStatus" voice="sentence" />
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';

import StatusBadge from '@/Components/Patterns/StatusBadge.vue';
import { inactiveInstitutionStatus } from '@/Constants/statusIcons';

const props = defineProps<{
  active?: boolean | number;
  /** Compact icon with tooltip and screen-reader label, for narrow table cells. */
  iconOnly?: boolean;
}>();

const isInactive = computed(() => props.active === false || props.active === 0);
</script>
