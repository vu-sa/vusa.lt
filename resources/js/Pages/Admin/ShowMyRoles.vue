<template>
  <OverviewPage
    :eyebrow="$t('shell.workspaces.pradzia.title')"
    :title="$t('access.title')"
    :lead="$t('access.lead')"
  >
    <OverviewSection
      variant="home"
      :icon="Briefcase"
      :title="$t('access.current.title')"
      :count="access.current.length"
      :empty="access.current.length === 0"
      :empty-text="$t('access.current.empty')"
      data-section="current"
    >
      <CollectionRowList
        :items="access.current"
        frame="attached"
        :item-key="term => term.id"
        :row-hover="() => false"
        data-testid="current-duties"
      >
        <template #default="{ item: term }">
          <MyDutyTermRow :term default-open />
        </template>
      </CollectionRowList>
    </OverviewSection>

    <OverviewSection
      v-if="access.upcoming.length > 0"
      variant="home"
      :icon="CalendarClock"
      :title="$t('access.upcoming.title')"
      :count="access.upcoming.length"
      data-section="upcoming"
    >
      <CollectionRowList
        :items="access.upcoming"
        frame="attached"
        :item-key="term => term.id"
        :row-hover="() => false"
        data-testid="upcoming-duties"
      >
        <template #default="{ item: term }">
          <MyDutyTermRow :term />
        </template>
      </CollectionRowList>
    </OverviewSection>

    <OverviewSection
      variant="home"
      :icon="Compass"
      :title="$t('access.capabilities.title')"
      :empty="!access.isSuperAdmin && workspaces.length === 0"
      :empty-text="$t('access.capabilities.empty')"
      data-section="capabilities"
    >
      <CollectionRowList
        v-if="access.isSuperAdmin"
        :items="['super-admin']"
        frame="attached"
        :row-hover="() => false"
      >
        <p :class="['text-sm text-foreground', ROW_PADDING_CLASS]" data-testid="super-admin">
          {{ $t('access.capabilities.super_admin') }}
        </p>
      </CollectionRowList>
      <CollectionRowList
        v-else
        :items="workspaces"
        frame="attached"
        :item-key="workspace => workspace.key"
        :row-hover="() => false"
        data-testid="capabilities"
      >
        <template #default="{ item: workspace }">
          <div :class="['flex flex-col gap-1 sm:flex-row sm:items-baseline sm:gap-6', ROW_PADDING_CLASS]">
            <span class="w-40 shrink-0 text-sm font-semibold text-foreground">{{ $t(workspace.label) }}</span>
            <ul class="flex flex-wrap gap-x-4 gap-y-1">
              <li v-for="section in workspace.sections" :key="section.key">
                <Link
                  :href="sectionHref(section)"
                  class="text-sm text-muted-foreground underline-offset-4 hover:text-foreground hover:underline pointer-coarse:inline-block pointer-coarse:py-2"
                >
                  {{ $t(section.label) }}
                </Link>
              </li>
            </ul>
          </div>
        </template>
      </CollectionRowList>
    </OverviewSection>

    <OverviewSection
      variant="home"
      :icon="ShieldCheck"
      :title="$t('access.direct.title')"
      :count="access.directRoles.length"
      :empty="access.directRoles.length === 0"
      :empty-text="$t('access.direct.empty')"
      data-section="direct"
    >
      <CollectionRowList
        :items="access.directRoles"
        frame="attached"
        :item-key="role => role"
        :row-hover="() => false"
        data-testid="direct-roles"
      >
        <template #default="{ item: role }">
          <p :class="['text-sm font-medium text-foreground', ROW_PADDING_CLASS]">
            {{ $t(role) }}
          </p>
        </template>
      </CollectionRowList>
    </OverviewSection>

    <OverviewSection
      v-if="access.ended.length > 0"
      variant="home"
      :icon="History"
      :title="$t('access.ended.title')"
      :count="access.ended.length"
      data-section="ended"
    >
      <CollectionRowList
        :items="access.ended"
        frame="attached"
        :item-key="term => term.id"
        :row-hover="() => false"
        data-testid="ended-duties"
      >
        <template #default="{ item: term }">
          <MyDutyTermRow :term />
        </template>
      </CollectionRowList>
    </OverviewSection>

    <OverviewSection
      id="history"
      variant="home"
      :icon="Clock"
      :title="$t('access.history.title')"
      :count="access.history.length"
      :empty="access.history.length === 0"
      :empty-text="$t('access.history.empty')"
      data-section="history"
    >
      <CollectionRowList
        :items="access.history"
        frame="attached"
        :item-key="change => `${change.kind}-${change.dutyName}-${change.date}`"
        :row-hover="() => false"
        data-testid="access-history"
      >
        <template #default="{ item: change }">
          <div
            :class="['flex flex-col gap-1 sm:flex-row sm:items-baseline sm:gap-6', ROW_PADDING_CLASS]"
            data-slot="access-change"
          >
            <span class="w-28 shrink-0 text-sm tabular-nums text-muted-foreground">{{ change.date }}</span>
            <span class="min-w-0 flex-1 text-sm">
              <span class="font-medium text-foreground">{{ $t(`access.history.${change.kind}`, { duty: historyDutyName(change) }) }}</span>
              <span v-if="change.institutionName" class="text-muted-foreground"> · {{ change.institutionName }}</span>
            </span>
          </div>
        </template>
      </CollectionRowList>
    </OverviewSection>
  </OverviewPage>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { Briefcase, CalendarClock, Clock, Compass, History, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import { MyDutyTermRow } from '@/Components/Duties';
import type { MyDutyTerm } from '@/Components/Duties/MyDutyTermRow.vue';
import type { HomeAccessChange } from '@/Components/Home/types';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import { OverviewSection } from '@/Components/Patterns';
import { sectionHref } from '@/Composables/useAdminNavigation';
import { changeDutyNameEndings } from '@/Utils/String';

const page = usePage();

const historyDutyName = (change: HomeAccessChange) => changeDutyNameEndings(
  page.props.auth?.user,
  change.dutyName,
  page.props.app.locale,
  page.props.auth?.user?.pronouns,
  change.useOriginalDutyName,
);

defineProps<{
  access: {
    isSuperAdmin: boolean;
    directRoles: string[];
    current: MyDutyTerm[];
    upcoming: MyDutyTerm[];
    ended: MyDutyTerm[];
    /** Dated starts and ends of terms, newest first (U14). */
    history: HomeAccessChange[];
  };
}>();

// What the user can open is the catalog's answer for them — the same list every menu reads.
const workspaces = computed(() => page.props.adminNavigation?.workspaces ?? []);
</script>
