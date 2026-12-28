<template>
  <LoadMoreButton
    :has-more
    :loading
    class="pt-6"
    data-slot="collection-load-more"
    @load="emit('load')"
  >
    <template #spinner>
      <Spinner class="size-4" />
    </template>
  </LoadMoreButton>
</template>

<script setup lang="ts">
import LoadMoreButton from '@/Components/Shared/LoadMoreButton.vue';
import { Spinner } from '@/Components/ui/spinner';

defineProps<{
  hasMore: boolean;
  loading: boolean;
}>();

const emit = defineEmits<{
  load: [];
}>();
</script>
