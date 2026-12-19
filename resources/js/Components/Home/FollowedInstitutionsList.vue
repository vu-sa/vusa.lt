<template>
  <OverviewSection
    :title="$t('Sekamos institucijos')"
    :icon="Eye"
    :variant="editorial ? 'editorial' : 'home'"
    content-ruled
    :href="route('institutions.index', { followed: 1 })"
    :href-label="$t('Visos sekamos (:count)', { count: String(followed.total) })"
    data-slot="followed-institutions"
  >
    <CollectionRowList
      :items="followed.items"
      :frame="editorial ? 'rules' : 'box'"
      :item-key="institution => institution.id"
      :row-muted="institution => institution.is_active === false"
    >
      <template #default="{ item: institution }">
        <Link :href="route('institutions.show', institution.id)" prefetch :class="cn(ROW_LINK_CLASS, 'relative flex-col gap-0.5', editorial && 'pl-10 sm:pl-10')">
          <Eye v-if="editorial" class="absolute top-3 left-3 size-4 text-muted-foreground" aria-hidden="true" />
          <span :class="editorial ? 'line-clamp-2 text-sm font-medium' : 'truncate font-semibold text-foreground'">{{ institution.name }}</span>
          <StatusText
            v-if="institution.is_active === false || institution.activity_status"
            :status="institution.is_active === false ? inactiveInstitutionStatus : institutionActivityStatuses[institution.activity_status as InstitutionActivityStatus]"
            class="text-xs"
          />
        </Link>
      </template>
    </CollectionRowList>
  </OverviewSection>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { Eye } from '@lucide/vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS } from '@/Components/Collection/rowList';
import { StatusText } from '@/Components/Patterns';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import { inactiveInstitutionStatus, institutionActivityStatuses } from '@/Constants/statusIcons';
import { cn } from '@/Utils/Shadcn/utils';
import type { InstitutionActivityStatus } from '@/Types/enums';

import type { HomeFollowedInstitutions } from './types';

/** Only rendered when something is followed; following is discovered on the institution pages. */
defineProps<{
  editorial?: boolean;
  followed: HomeFollowedInstitutions;
}>();
</script>
