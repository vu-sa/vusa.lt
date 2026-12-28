<template>
  <OverviewSection
    :title="$t('Sekamos institucijos')"
    :count="followed.total"
    :icon="Eye"
    show-icon
    :href="route('institutions.index', { followed: 1 })"
    :href-label="$t('Visos sekamos')"
    data-slot="followed-institutions"
  >
    <CollectionRowList
      :items="followed.items"
      frame="panel"
      :item-key="(institution) => institution.id"
      :row-muted="(institution) => institution.is_active === false"
    >
      <template #default="{ item: institution }">
        <Link
          :href="route('institutions.show', institution.id)"
          prefetch
          :class="cn(ROW_LINK_CLASS, 'items-center')"
        >
          <InstitutionIcon :scope="institution.governance_scope" />
          <span class="min-w-0 flex-1">
            <InstitutionName
              v-if="institution.is_active === false"
              :name="institution.name"
              archived
              :class="ROW_TITLE_CLASS"
            />
            <span v-else :class="[ROW_TITLE_CLASS, 'line-clamp-2']">{{ institution.name }}</span>
            <StatusText
              v-if="institution.is_active !== false && institution.activity_status"
              :status="
                institutionActivityStatuses[
                  institution.activity_status as InstitutionActivityStatus
                ]
              "
              class="mt-0.5 flex text-xs"
            />
          </span>
        </Link>
      </template>
    </CollectionRowList>
  </OverviewSection>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Eye } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS, ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import InstitutionIcon from '@/Components/Institutions/InstitutionIcon.vue';
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import { StatusText } from '@/Components/Patterns';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import { institutionActivityStatuses } from '@/Constants/statusIcons';
import type { InstitutionActivityStatus } from '@/Types/enums';
import { cn } from '@/Utils/Shadcn/utils';

import type { HomeFollowedInstitutions } from './types';

/** Only rendered when something is followed; following is discovered on the institution pages. */
defineProps<{
  followed: HomeFollowedInstitutions;
}>();
</script>
