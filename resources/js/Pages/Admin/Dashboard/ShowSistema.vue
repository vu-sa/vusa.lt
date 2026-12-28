<template>
  <OverviewPage
    :eyebrow="$t('shell.workspaces.sistema.title')"
    :title="$t('sistema.overview.title')"
    :head-title="`${$t('shell.workspaces.sistema.title')} · ${$t('sistema.overview.title')}`"
  >
    <template v-if="canSeeRequests || alerts.length > 0" #attention>
      <OverviewSection
        v-if="canSeeRequests"
        :title="$t('sistema.overview.new_requests')"
        :empty="newRequests.length === 0"
        :empty-text="$t('sistema.overview.new_requests_empty')"
        :href="requestsHref"
        :href-label="$t('shell.sections.pagalbos_uzklausos')"
      >
        <CollectionRowList
          :items="newRequests"
          frame="panel"
          :item-key="(request) => request.id"
          data-slot="new-requests"
        >
          <template #default="{ item: request }">
            <Link
              :href="route('supportRequests.show', request.id)"
              prefetch
              :class="cn(ROW_LINK_CLASS, 'items-center')"
            >
              <span class="min-w-0 flex-1">
                <span :class="[ROW_TITLE_CLASS, 'block truncate']">{{ request.title }}</span>
                <span v-if="request.reporter" :class="[ROW_SUB_CLASS, 'mt-0.5 block truncate']">{{
                  request.reporter
                }}</span>
              </span>
              <span v-if="request.created_at" class="shrink-0 text-xs text-muted-foreground">{{
                formatNearDate(request.created_at)
              }}</span>
            </Link>
          </template>
        </CollectionRowList>
      </OverviewSection>

      <OverviewAlerts v-if="alerts.length > 0" :alerts />
    </template>

    <WorkspaceSectionTiles workspace-key="sistema" />

    <Deferred v-if="canSeeRoles" data="problems">
      <template #fallback>
        <Skeleton class="h-10 w-full" />
      </template>
      <OverviewSection
        :title="$t('sistema.overview.status')"
        :href="route('systemStatus')"
        :href-label="$t('sistema.overview.status_link')"
      >
        <p
          v-if="(problems ?? []).length === 0"
          :class="[ROW_LIST_CLASS, ROW_PADDING_CLASS, 'text-sm text-muted-foreground']"
          data-slot="system-ok"
        >
          {{ $t('sistema.overview.status_ok') }}
        </p>
        <ul v-else :class="ROW_LIST_CLASS" data-slot="system-problems">
          <li
            v-for="problem in problems"
            :key="problem.check"
            :class="[
              ROW_PADDING_CLASS,
              'text-sm font-medium',
              problem.status === 'error' ? 'text-status-danger' : 'text-status-attention',
            ]"
          >
            {{
              $t('sistema.overview.status_problem', {
                check: $t(`sistema.overview.checks.${problem.check}`),
                status: $t(`sistema.overview.statuses.${problem.status}`),
              })
            }}
          </li>
        </ul>
      </OverviewSection>
    </Deferred>
  </OverviewPage>
</template>

<script setup lang="ts">
import { Deferred, Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import {
  ROW_LINK_CLASS,
  ROW_LIST_CLASS,
  ROW_PADDING_CLASS,
  ROW_SUB_CLASS,
  ROW_TITLE_CLASS,
} from '@/Components/Collection/rowList';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import OverviewAlerts, { type OverviewAlert } from '@/Components/Overview/OverviewAlerts.vue';
import WorkspaceSectionTiles from '@/Components/Overview/WorkspaceSectionTiles.vue';
import { OverviewSection } from '@/Components/Patterns';
import { Skeleton } from '@/Components/ui/skeleton';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<{
  canSeeRequests: boolean;
  canSeeRoles: boolean;
  counts: { queuedMail: number | null; futureDutyHolders: number | null };
  newRequests: { id: string; title: string; reporter: string | null; created_at: string | null }[];
  problems?: { check: string; status: string }[];
}>();

const { formatNearDate } = useDateFormatter();

// `supportRequests.index` only redirects here; link the destination itself.
const requestsHref = route('mySupportRequests.index', { tab: 'all' });

const alerts = computed(() => {
  const items: OverviewAlert[] = [];

  if ((props.counts.queuedMail ?? 0) > 0) {
    items.push({
      key: 'queued_mail',
      label: $t('sistema.overview.queued_mail'),
      count: props.counts.queuedMail!,
      href: route('mailQueue'),
    });
  }

  if ((props.counts.futureDutyHolders ?? 0) > 0) {
    items.push({
      key: 'future_duty_holders',
      label: $t('sistema.overview.future_duty_holders'),
      count: props.counts.futureDutyHolders!,
      href: route('users.index', { future_duty: 'scheduled' }),
      quiet: true,
    });
  }

  return items;
});
</script>
