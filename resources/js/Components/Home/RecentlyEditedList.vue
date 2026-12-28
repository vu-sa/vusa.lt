<template>
  <!-- Nothing edited is not a status worth reporting, so an empty list leaves no trace. -->
  <OverviewSection v-if="records.length > 0" :title="$t('Neseniai redaguota')">
    <CollectionRowList
      :items="records"
      frame="panel"
      :item-key="(record) => `${record.type}:${record.id}`"
      data-slot="recently-edited"
    >
      <template #default="{ item: record }">
        <Link :href="record.href" prefetch :class="cn(ROW_LINK_CLASS, 'items-center')">
          <InstitutionIcon
            v-if="record.type === ModelEnum.INSTITUTION"
            :scope="record.governance_scope"
          />
          <EntityTypeMark v-else :type="record.type" icon-only plain />
          <span class="sr-only">{{ $t(getEntityTypeDefinition(record.type)?.label ?? '') }}:</span>
          <span :class="[ROW_TITLE_CLASS, 'min-w-0 flex-1 truncate']" :title="record.title">{{
            record.title
          }}</span>
          <time :class="[ROW_SUB_CLASS, 'shrink-0']" :datetime="record.changed_at">{{
            formatNearDate(record.changed_at, { thresholdDays: 365 })
          }}</time>
        </Link>
      </template>
    </CollectionRowList>
  </OverviewSection>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS, ROW_SUB_CLASS, ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import InstitutionIcon from '@/Components/Institutions/InstitutionIcon.vue';
import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import { ModelEnum } from '@/Types/enums';
import { cn } from '@/Utils/Shadcn/utils';

import type { HomeRecentRecord } from './types';

defineProps<{
  records: HomeRecentRecord[];
}>();

const { formatNearDate } = useDateFormatter();
</script>
