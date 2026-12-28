<template>
  <Link
    :href="route('meetings.show', meeting.id)"
    prefetch
    :class="cn(ROW_LINK_CLASS, 'items-center gap-4')"
  >
    <RowDate :date="meeting.start_time" />
    <span class="min-w-0 flex-1">
      <span :class="[ROW_TITLE_CLASS, 'line-clamp-2']">{{ meeting.title }}</span>
      <span :class="[ROW_SUB_CLASS, 'mt-0.5 flex items-center gap-1.5 truncate']">
        <span
          v-if="meeting.is_followed"
          class="inline-flex shrink-0 items-center gap-1 text-foreground"
          data-slot="upcoming-meeting-followed"
        >
          <Eye class="size-3.5" aria-hidden="true" />
          {{ $t('Seki') }}
          <span aria-hidden="true" class="text-border">·</span>
        </span>
        <InstitutionName
          v-if="meeting.institution_name"
          :name="meeting.institution_name"
          :archived="meeting.institution_is_active === false"
          class="[&_[data-slot=institution-name-text]]:truncate"
          native-title
        />
      </span>
    </span>
    <span :class="[ROW_SUB_CLASS, 'shrink-0']">{{
      formatNearDate(meeting.start_time, { thresholdDays: 365 })
    }}</span>
  </Link>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Eye } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { ROW_LINK_CLASS, ROW_SUB_CLASS, ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { cn } from '@/Utils/Shadcn/utils';

import RowDate from './RowDate.vue';
import type { HomeMeeting } from './types';

defineProps<{
  meeting: HomeMeeting;
}>();

const { formatNearDate } = useDateFormatter();
</script>
