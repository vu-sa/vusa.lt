<template>
  <div role="search" class="min-w-0 flex-1" data-slot="public-search-input">
    <SearchField
      :id
      v-model="model"
      :placeholder
      :aria-label="ariaLabel ?? placeholder"
      @submit="emit('submit', $event)"
      @clear="emit('clear')"
    />
  </div>
</template>

<script setup lang="ts">
import SearchField from '@/Components/Shared/SearchField.vue';

/** The text field above a public listing: search icon, a 44px field and a clear button. */
defineProps<{
  placeholder: string;
  /** Defaults to the placeholder, which names what is searched. */
  ariaLabel?: string;
  id?: string;
}>();

const model = defineModel<string>({ required: true });

const emit = defineEmits<{
  submit: [query: string];
  clear: [];
}>();
</script>
