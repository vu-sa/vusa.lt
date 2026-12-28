<template>
  <OverviewPage
    :eyebrow="$t('shell.workspaces.organizacija.title')"
    :title="$t('organizacija.overview.title')"
    :head-title="`${$t('shell.workspaces.organizacija.title')} · ${$t('organizacija.overview.title')}`"
  >
    <template v-if="canSeeDuties" #attention>
      <OverviewSection
        :title="$t('organizacija.overview.ending')"
        :empty="endingTerms.length === 0"
        :empty-text="$t('organizacija.overview.ending_empty')"
        :href="route('dutiables.timeline')"
        :href-label="$t('shell.sections.pareigybiu_laikotarpiai')"
      >
        <CollectionRowList
          :items="endingTerms"
          frame="panel"
          :item-key="(term) => term.id"
          data-slot="ending-terms"
        >
          <template #default="{ item: term }">
            <Link
              :href="route('duties.show', term.duty_id)"
              prefetch
              :class="cn(ROW_LINK_CLASS, 'items-center')"
            >
              <span class="min-w-0 flex-1">
                <span :class="[ROW_TITLE_CLASS, 'block truncate']"
                  ><InflectedDutyName
                    :name="term.duty"
                    :holder="{ name: term.user, pronouns: term.pronouns }"
                    :use-original-duty-name="term.use_original_duty_name"
                /></span>
                <span v-if="term.user" :class="[ROW_SUB_CLASS, 'mt-0.5 block truncate']">{{
                  term.user
                }}</span>
              </span>
              <span v-if="term.ends_on" class="shrink-0 text-xs text-status-attention">
                {{ $t('organizacija.overview.ends_on', { date: formatNearDate(term.ends_on) }) }}
              </span>
            </Link>
          </template>
        </CollectionRowList>
      </OverviewSection>

      <OverviewSection
        :title="$t('responsibilities.attention.no_coordinator')"
        :empty="coordinatorGaps.length === 0"
        :empty-text="$t('responsibilities.attention.no_coordinator_empty')"
      >
        <p class="text-sm text-muted-foreground">
          {{ $t('responsibilities.attention.no_coordinator_hint') }}
        </p>
        <ul class="mt-3 flex flex-wrap gap-2" data-slot="coordinator-gaps">
          <li
            v-for="tenant in coordinatorGaps"
            :key="tenant.id"
            class="border border-border px-2 py-1 text-sm"
          >
            {{ tenant.shortname }}
          </li>
        </ul>
      </OverviewSection>

      <OverviewAlerts v-if="alerts.length > 0" :alerts />
    </template>

    <WorkspaceSectionTiles workspace-key="organizacija" />

    <Deferred data="recentlyEdited">
      <template #fallback>
        <CollectionSkeleton :rows="2" />
      </template>
      <RecentlyEditedList :records="recentlyEdited ?? []" />
    </Deferred>
  </OverviewPage>
</template>

<script setup lang="ts">
import { Deferred, Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS, ROW_SUB_CLASS, ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import RecentlyEditedList from '@/Components/Home/RecentlyEditedList.vue';
import type { HomeRecentRecord } from '@/Components/Home/types';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import OverviewAlerts from '@/Components/Overview/OverviewAlerts.vue';
import WorkspaceSectionTiles from '@/Components/Overview/WorkspaceSectionTiles.vue';
import { CollectionSkeleton, OverviewSection } from '@/Components/Patterns';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<{
  canSeeDuties: boolean;
  counts: { emptyDuties: number | null };
  endingTerms: {
    id: string;
    duty_id: string;
    duty: string;
    user: string | null;
    pronouns?: string | { lt?: string; en?: string } | null;
    use_original_duty_name?: boolean;
    ends_on: string | null;
  }[];
  coordinatorGaps: { id: number; shortname: string }[];
  recentlyEdited?: HomeRecentRecord[];
}>();

const { formatNearDate } = useDateFormatter();

const alerts = computed(() =>
  props.canSeeDuties && (props.counts.emptyDuties ?? 0) > 0
    ? [
        {
          key: 'empty_duties',
          label: $t('organizacija.overview.empty_duties'),
          count: props.counts.emptyDuties!,
          href: route('duties.index'),
        },
      ]
    : [],
);
</script>
