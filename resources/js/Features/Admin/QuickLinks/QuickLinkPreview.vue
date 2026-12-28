<template>
  <FormPanel :title="$t('Peržiūra')" :icon="Eye" flush data-testid="quick-link-preview">
    <!-- Inert: a preview's links must neither open nor take the focus. -->
    <div
      inert
      data-surface="public"
      class="overflow-hidden rounded-b-lg bg-background text-foreground"
    >
      <div class="flex h-11 items-center gap-5 border-b border-border bg-secondary px-4">
        <span
          class="shrink-0 text-xs font-bold tracking-[0.2em] whitespace-nowrap text-brand uppercase"
          >{{ tenantName }}</span
        >
        <!-- A missing address must not empty the preview. -->
        <QuickLink
          :quick-link="
            {
              ...quickLink,
              text: quickLink.text || '…',
              link: quickLink.link || '#',
            } as App.Entities.QuickLink
          "
        />
      </div>
    </div>
  </FormPanel>
</template>

<script setup lang="ts">
import { Eye } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import FormPanel from '@/Components/Patterns/FormPanel.vue';
import QuickLink from '@/Components/Public/Nav/QuickLink.vue';

/** The quick link as it stands on the bar under the public menu. */
defineProps<{
  quickLink: Partial<App.Entities.QuickLink>;
  tenantName: string;
}>();
</script>
