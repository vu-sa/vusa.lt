<template>
  <!-- Reads as the field's hint: the address follows from what is typed above it. -->
  <p
    v-if="preview || isChecking"
    class="text-xs leading-snug text-muted-foreground"
    data-slot="permalink-preview-hint"
  >
    <template v-if="isChecking">
      {{ $t('Skaičiuojama...') }}
    </template>
    <template v-else-if="preview">
      {{ $t('Adresas') }}: <span class="break-all text-foreground">{{ preview.url }}</span>.
      {{ $t('Jį galėsi pakeisti vėliau.') }}
    </template>
  </p>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

defineProps<{
  preview: { permalink: string; url: string } | null;
  isChecking?: boolean;
}>();
</script>
