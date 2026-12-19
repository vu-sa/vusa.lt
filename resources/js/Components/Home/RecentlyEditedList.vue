<template>
  <!-- Nothing edited is not a status worth reporting, so an empty list leaves no trace. -->
  <OverviewSection v-if="records.length > 0" :title="$t('Neseniai redaguota')" :icon="History" :variant="editorial ? 'editorial' : 'home'" content-ruled>
    <CollectionRowList
      :items="records"
      :frame="editorial ? 'rules' : 'box'"
      :item-key="record => `${record.type}:${record.id}`"
      :class="!editorial && 'backdrop-blur-sm'"
      data-slot="recently-edited"
    >
      <template #default="{ item: record }">
        <Link :href="record.href" prefetch :class="cn(ROW_LINK_CLASS, 'relative flex-col gap-1', editorial && 'pl-10 sm:pl-10')">
          <History v-if="editorial" class="absolute top-3 left-3 size-4 text-muted-foreground" aria-hidden="true" />
          <span :class="['line-clamp-2 text-pretty text-foreground', editorial ? 'text-sm font-medium' : 'font-semibold']">{{ record.title }}</span>
          <span class="flex flex-wrap items-center gap-x-2 text-xs text-muted-foreground">
            <EntityTypeMark :type="record.type" class="text-xs" />
            <span aria-hidden="true">·</span>
            <span>{{ formatNearDate(record.changed_at, { thresholdDays: 365 }) }}</span>
          </span>
        </Link>
      </template>
    </CollectionRowList>
  </OverviewSection>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { History } from '@lucide/vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS } from '@/Components/Collection/rowList';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { cn } from '@/Utils/Shadcn/utils';

import type { HomeRecentRecord } from './types';

defineProps<{
  editorial?: boolean;
  records: HomeRecentRecord[];
}>();

const { formatNearDate } = useDateFormatter();
</script>
