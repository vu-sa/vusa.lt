<template>
  <OverviewSection
    variant="home"
    content-ruled
    :title="$t('reservations.record.details')"
    :icon="ClipboardList"
  >
    <div class="divide-y divide-border/60 u-panel" data-slot="reservation-info-card">
      <slot />
    </div>
  </OverviewSection>
</template>

<script setup lang="ts">
import { ClipboardList } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { OverviewSection } from '@/Components/Patterns';
</script>
