<template>
  <OverviewSection variant="home" content-ruled :title="$t('reservations.record.details')" :icon="ClipboardList">
    <div
      class="divide-y divide-border/60 rounded-md border border-border bg-card/60 backdrop-blur-sm [.a11y-contrast_&]:bg-card [.a11y-contrast_&]:backdrop-blur-none"
      data-slot="reservation-info-card"
    >
      <slot />
    </div>
  </OverviewSection>
</template>

<script setup lang="ts">
import { ClipboardList } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { OverviewSection } from '@/Components/Patterns';
</script>
