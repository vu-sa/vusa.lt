<template>
  <div class="space-y-1 u-inset rounded-lg px-4 py-3 text-sm" data-testid="current-agenda-title">
    <p class="text-xs text-muted-foreground">
      {{ $t('agenda_templates.ui.current_title') }}
    </p>
    <p class="wrap-anywhere text-foreground">
      {{ title }}
    </p>
    <p v-if="context" class="text-xs text-muted-foreground">
      {{ context }}
    </p>
    <p class="text-xs text-muted-foreground">
      {{ $t('agenda_templates.ui.replaces_title') }}
    </p>
  </div>
</template>

<script setup lang="ts">
/** Shown while a template is applied, because saving writes a new title over this one. */
defineProps<{ title: string; context?: string }>();
</script>
