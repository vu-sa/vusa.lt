<template>
  <div data-slot="wiki-search">
    <SearchField
      v-model="query"
      :placeholder
      :aria-label="label"
      :clear-label="$t('common.clear_search')"
      data-admin-collection-search
    />
  </div>
</template>

<script setup lang="ts">
import SearchField from '@/Components/Shared/SearchField.vue';

defineProps<{ label: string; placeholder: string }>();
const query = defineModel<string>({ required: true });
</script>
