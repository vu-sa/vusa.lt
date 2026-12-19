<template>
  <OverviewPage
    class="isolate gap-8! lg:gap-10!"
    :title="$t('Mano VU SA')"
  >
    <template #hero>
      <div
        v-if="weatherOn"
        aria-hidden="true"
        class="pointer-events-none fixed inset-0 -z-10 mx-auto max-w-7xl bg-background/45 backdrop-blur-md
          [mask-image:linear-gradient(to_right,transparent,black_2%,black_98%,transparent)]"
      />
      <HomeHero :greeting :image="heroImage">
        <template v-if="season && weatherOn" #meta>
          <SeasonHeroWeather />
        </template>
        <template v-if="isDesktopHome && ((season && decorationsOn) || (seasonCountdown && seasonalDecorations))" #aside>
          <Deferred v-if="season && decorationsOn" data="seasonTree">
            <template #fallback>
              <span />
            </template>
            <SeasonTreeHero v-if="seasonTree" :tree="seasonTree" />
          </Deferred>
          <SeasonCountdown v-else-if="seasonCountdown && seasonalDecorations" :starts-at="seasonCountdown.startsAt" />
        </template>
      </HomeHero>
    </template>

    <!-- Below md the countdown sits under the hero. -->
    <SeasonCountdown v-if="!isDesktopHome && seasonCountdown && seasonalDecorations" :starts-at="seasonCountdown.startsAt" variant="row" class="md:hidden" />

    <!-- One grid: the sidebar keeps its place whatever the main column holds; phones stack it after. -->
    <div class="grid gap-8 lg:grid-cols-[1.65fr_1fr]" data-slot="home-primary-section">
      <div class="flex min-w-0 flex-col gap-7 lg:gap-8">
        <div class="flex flex-col gap-7 empty:hidden lg:gap-8" data-slot="home-work">
          <AttentionQueue
            :tasks="visibleTasks"
            :stats="taskStats"
            :remaining-count="Math.max(0, taskStats.total - visibleTasks.length)"
            :more-href="route('tasks.index')"
          />

          <MyActivityRequests v-if="activeActivityRequests" :requests="activeActivityRequests" />
        </div>

        <Deferred v-if="hasAtstovavimas" :data="deferredProps">
          <template #fallback>
            <CollectionSkeleton :rows="3" />
          </template>
          <InstitutionsNeedingAttention
            editorial
            :institutions="institutionsNeedingAttention ?? []"
            @record="recordActivityFor"
          />
        </Deferred>

        <UpcomingMeetingsList
          v-if="hasAtstovavimas"
          editorial
          :meetings="upcomingMeetings"
          :total="upcomingMeetingsTotal"
          :href="route('dashboard.atstovavimas')"
        />

        <OverviewStatusList editorial />
      </div>

      <aside class="flex min-w-0 flex-col gap-7 lg:gap-8" data-slot="home-sidebar">
        <CreateShortcuts :reservation-draft />
        <!-- Below md the hero has no room for the tree, so it comes down here as a card. -->
        <Deferred v-if="!isDesktopHome && season && decorationsOn" data="seasonTree">
          <template #fallback>
            <CollectionSkeleton :rows="1" class="md:hidden" />
          </template>
          <SeasonTreeCard v-if="seasonTree" :tree="seasonTree" class="md:hidden" />
        </Deferred>
        <QuickAccess :registration-forms :columns="2" data-slot="home-destinations-section" />
      </aside>
    </div>

    <Deferred :data="deferredProps">
      <template #fallback>
        <CollectionSkeleton :rows="3" />
      </template>
      <div
        v-if="followedInstitutions?.total || recentlyEdited?.length"
        class="grid min-w-0 gap-8"
        :class="followedInstitutions?.total && recentlyEdited?.length
          ? 'md:grid-cols-2'
          : 'lg:[&_ul]:grid lg:[&_ul]:grid-cols-3 lg:[&_ul]:divide-x lg:[&_ul]:divide-y-0'"
        data-slot="home-reference"
      >
        <FollowedInstitutionsList v-if="followedInstitutions?.total" editorial :followed="followedInstitutions" />
        <RecentlyEditedList v-if="recentlyEdited?.length" editorial :records="recentlyEdited" />
      </div>
      <SiteContentLists :events="upcomingCalendarEvents ?? []" :news="latestNews ?? []" />
    </Deferred>
  </OverviewPage>
</template>

<script setup lang="ts">
import { Deferred, router, usePage } from '@inertiajs/vue3';
import { useMediaQuery } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, watch } from 'vue';
import type { DriveStep } from 'driver.js';

import MyActivityRequests, { type ActiveActivityRequests } from '@/Components/Home/MyActivityRequests.vue';
import AttentionQueue from '@/Components/Home/AttentionQueue.vue';
import CreateShortcuts from '@/Components/Home/CreateShortcuts.vue';
import QuickAccess from '@/Components/Home/QuickAccess.vue';
import FollowedInstitutionsList from '@/Components/Home/FollowedInstitutionsList.vue';
import HomeHero from '@/Components/Home/HomeHero.vue';
import InstitutionsNeedingAttention from '@/Components/Home/InstitutionsNeedingAttention.vue';
import RecentlyEditedList from '@/Components/Home/RecentlyEditedList.vue';
import SiteContentLists from '@/Components/Home/SiteContentLists.vue';
import UpcomingMeetingsList from '@/Components/Home/UpcomingMeetingsList.vue';
import type {
  HomeCalendarPreview,
  HomeFollowedInstitutions,
  HomeHeroImage,
  HomeMeeting,
  HomeNewsPreview,
  HomeRecentRecord,
  HomeRegistrationForm,
  HomeTask,
  InstitutionActivityInsight,
} from '@/Components/Home/types';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import type { ReservationCartSummary } from '@/Components/Reservations/types';
import { CollectionSkeleton, OverviewStatusList } from '@/Components/Patterns';
import { addressivize } from '@/Utils/String';
import { SeasonCountdown, SeasonHeroWeather, SeasonTreeCard, SeasonTreeHero, useSeason, type SeasonTreeSummary } from '@/Features/Admin/Seasons';
import { useProductTour } from '@/Composables/useProductTour';
import { useIsMobile } from '@/Composables/useIsMobile';
import { provideTour } from '@/Composables/useTourProvider';
import { useActionWindow, type ActionWindowInstitutionRef } from '@/Composables/useActionWindow';
import { useUIPreferences } from '@/Composables/useUIPreferences';

import type { PageProps } from '@/Types';

interface TaskStats {
  total: number;
  overdue: number;
  dueSoon: number;
}

// The first response carries the queue and upcoming meetings; the rest arrives as one deferred group.
const props = defineProps<{
  activeActivityRequests: ActiveActivityRequests;
  /** Set when the URL asked for the ActionWindow (a reminder's answer buttons, U21). */
  actionWindowLaunch: { flow: 'meeting.create' | 'check-in'; institution: ActionWindowInstitutionRef } | null;
  taskStats: TaskStats;
  upcomingTasks: HomeTask[];
  upcomingMeetings: HomeMeeting[];
  upcomingMeetingsTotal: number;
  followedInstitutions?: HomeFollowedInstitutions;
  heroImage: HomeHeroImage | null;
  institutionsNeedingAttention?: InstitutionActivityInsight[];
  upcomingCalendarEvents?: HomeCalendarPreview[];
  latestNews?: HomeNewsPreview[];
  recentlyEdited?: HomeRecentRecord[];
  registrationForms: HomeRegistrationForm[];
  /** The user's unfinished reservation, so a started one is one tap away. */
  reservationDraft: ReservationCartSummary | null;
  /** Only in the winter season, deferred on its own. */
  seasonTree?: SeasonTreeSummary;
  /** The week before the season: when it starts. */
  seasonCountdown?: { startsAt: string } | null;
}>();

const { season, decorationsOn, weatherOn } = useSeason();
const isDesktopHome = useMediaQuery('(min-width: 768px)');
// Not `decorationsOn`: it needs an active season, and the countdown only runs before one.
const { savingSeasonalDecorations, seasonalDecorations } = useUIPreferences();

watch(() => decorationsOn.value && !savingSeasonalDecorations.value, (ready) => {
  if (ready && props.seasonTree === undefined) {
    router.reload({ only: ['seasonTree'] });
  }
});

const deferredProps = ['institutionsNeedingAttention', 'upcomingCalendarEvents', 'latestNews', 'recentlyEdited', 'followedInstitutions'];

const visibleTasks = computed(() => props.upcomingTasks.slice(0, 3));

const page = usePage<PageProps>();

// Not `index.meeting`: every admin may browse public meetings, but only reps work on them.
const hasAtstovavimas = computed(() => Boolean(
  props.upcomingMeetings?.length
  || page.props.auth?.can?.create?.meeting,
));

const actionWindow = useActionWindow();

const isMobile = useIsMobile();

const tourStep = (key: string, anchor?: string): DriveStep => ({
  element: anchor ? `[data-tour="${anchor}"]` : undefined,
  popover: {
    title: $t(`tutorials.admin_home.${key}.title`),
    description: $t(`tutorials.admin_home.${key}.description`),
  },
});

// Phones and desktops have different chrome, so each gets its own walk through it.
const tourSteps = computed<DriveStep[]>(() => isMobile.value
  ? [
      tourStep('welcome'),
      tourStep('section_switcher', 'section-switcher'),
      tourStep('command_palette_mobile', 'command-palette-mobile'),
      tourStep('action_create', 'action-create-mobile'),
      tourStep('tasks_card', 'tasks-card'),
      tourStep('mobile_menu', 'mobile-menu'),
    ]
  : [
      tourStep('welcome'),
      tourStep('workspaces', 'workspace-picker'),
      tourStep('all_sections', 'all-sections'),
      tourStep('command_palette', 'command-palette'),
      tourStep('action_create', 'action-create'),
      tourStep('tasks_card', 'tasks-card'),
      tourStep('quick_actions', 'quick-actions'),
      tourStep('account_menu', 'account-menu'),
    ]);

const { startTour, startTourIfNew } = useProductTour({
  tourId: 'admin-welcome-v2',
  steps: () => tourSteps.value,
});

provideTour(startTour);

/** Lets the shell and the first cards settle before driver.js measures them. */
const TOUR_START_DELAY_MS = 1000;

// A reminder's answer buttons open Pradžia with the window already on the right flow (U21).
onMounted(() => {
  const launch = props.actionWindowLaunch;

  if (!launch) {
    setTimeout(() => startTourIfNew(), TOUR_START_DELAY_MS);
    return;
  }

  actionWindow.open({ flow: launch.flow, institution: launch.institution });

  // Strip the query so a refresh does not reopen a window the rep has already answered.
  const url = new URL(window.location.href);
  url.searchParams.delete('window');
  url.searchParams.delete('institution');
  window.history.replaceState(window.history.state, '', url);
});

// Lithuanian addresses the rep in the vocative: "Labas, Justinai".
const greeting = computed(() => {
  const firstName = page.props.auth?.user?.name?.split(' ')[0];
  if (!firstName) return $t('Labas');
  return `${$t('Labas')}, ${page.props.app.locale === 'lt' ? addressivize(firstName) : firstName}`;
});

const recordActivityFor = (institution: InstitutionActivityInsight) => {
  actionWindow.open({ flow: 'institution.report', institution: { id: institution.id, name: institution.name } });
};

</script>
