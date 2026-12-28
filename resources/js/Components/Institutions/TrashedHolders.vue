<template>
  <p v-if="holders.length" class="text-xs text-muted-foreground" data-slot="trashed-holders">
    <template v-for="(holder, index) in shown" :key="holder.id">
      <template v-if="index > 0">, </template>{{ holder.name
      }}<template v-if="holder.deleted"> ({{ $t('trash.in_trash') }})</template>
    </template>
    <template v-if="holders.length > shown.length"> +{{ holders.length - shown.length }}</template>
  </p>
</template>

<script lang="ts">
export interface TrashedHolder {
  id: string;
  name: string;
  deleted: boolean;
}
</script>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

/** Who has held a deleted duty, newest term first; some of them may be in the trash too. */
const props = defineProps<{ holders: TrashedHolder[] }>();

const SHOWN = 3;
const shown = computed(() => props.holders.slice(0, SHOWN));
</script>
