<template>
  <p v-if="items.length === 0" class="text-muted-foreground">
    {{ isUpcoming ? $t('Darbotvarkė dar nepaskelbta') : $t('Darbotvarkė dar neįvesta') }}
  </p>
  <ol v-else class="space-y-2.5" data-slot="agenda-outline">
    <li v-for="(item, index) in items" :key="item.id" class="flex gap-3 leading-relaxed">
      <span class="w-5 shrink-0 text-right text-muted-foreground tabular-nums"
        >{{ index + 1 }}.</span
      >
      <span class="min-w-0 flex-1 text-pretty text-foreground">{{ item.title }}</span>
      <time v-if="item.start_time" class="shrink-0 text-sm text-muted-foreground tabular-nums">{{
        item.start_time.slice(0, 5)
      }}</time>
    </li>
  </ol>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

/** What a meeting is about, by title only; decisions and votes are on the meeting's page. */
defineProps<{
  items: App.Entities.AgendaItem[];
  isUpcoming?: boolean;
}>();
</script>
