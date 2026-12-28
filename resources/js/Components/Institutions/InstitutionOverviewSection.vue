<template>
  <div class="flex flex-col gap-10" data-slot="institution-overview">
    <div
      v-if="showDuties || secretaries.length"
      :class="[
        'grid grid-cols-[minmax(0,1fr)] gap-10',
        showDuties &&
          secretaries.length &&
          'xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] xl:gap-16',
      ]"
    >
      <InstitutionDutiesSection
        v-if="duties && showDuties"
        :duties
        :total-count="institution.duties_count"
        preview
        :institution-id="institution.id"
        :can-create="canCreateDuty"
        :can-manage="false"
        @view-all="$emit('navigate-tab', 'duties')"
        @assign="$emit('assign', $event)"
        @edit-term="(duty, user) => $emit('edit-term', duty, user)"
      />

      <!-- Nominated for the current term (O22). Distinct from the body's members: a secretary
           need not hold a duty here at all. -->
      <OverviewSection
        v-if="secretaries.length"
        variant="home"
        :title="$t('secretaries.label')"
        :icon="UserCheck"
      >
        <PeopleContactList :people="secretaries" compact />
      </OverviewSection>
    </div>

    <OverviewSection
      v-if="studyPrograms?.length"
      variant="home"
      :title="$t('Studijų programos')"
      :icon="GraduationCap"
      :count="studyPrograms.length"
      data-testid="institution-study-programs"
    >
      <ul class="flex flex-wrap gap-2">
        <li v-for="program in studyPrograms" :key="program.id" class="max-w-full">
          <component
            :is="program.can_update ? Link : 'span'"
            :href="program.can_update ? route('studyPrograms.edit', program.id) : undefined"
            :class="[
              'inline-flex max-w-full items-center gap-2 rounded-md border px-3 py-1.5 text-sm pointer-coarse:min-h-11',
              program.can_update ? 'u-control' : 'u-control-ground',
            ]"
          >
            <span class="min-w-0 break-words">{{ program.name }}</span>
            <span class="shrink-0 text-xs text-muted-foreground">{{ program.degree }}</span>
          </component>
        </li>
      </ul>
    </OverviewSection>

    <OverviewSection
      v-if="!isArchived || displayMeetings.length > 0"
      variant="home"
      :title="upcomingMeeting ? $t('Posėdžiai') : $t('Paskutiniai posėdžiai')"
      :icon="CalendarIcon"
      content-ruled
    >
      <template v-if="displayMeetings.length > 0 && meetingsTab" #actions>
        <SectionHeaderAction
          :label="entityText('all', 'meeting')"
          trailing-chevron
          @click="$emit('navigate-tab', 'meetings')"
        />
      </template>

      <!-- Cards from md; below it a swipeable row, so three cards never make the phone overview three screens long. -->
      <ul
        v-if="displayMeetings.length > 0"
        :class="[
          'flex snap-x snap-mandatory [scrollbar-width:thin] gap-3 overflow-x-auto pb-1',
          'md:grid md:grid-cols-3 md:gap-4 md:overflow-visible md:pb-0',
        ]"
        data-slot="institution-recent-meetings"
      >
        <li
          v-for="meeting in displayMeetings"
          :key="meeting.id"
          class="w-[85%] max-w-80 shrink-0 snap-start md:w-auto md:max-w-none"
        >
          <MeetingCard :meeting :href="route('meetings.show', meeting.id)" />
        </li>
      </ul>
      <EmptyState
        v-else-if="overview.meetings_hidden"
        :title="$t('Posėdžiai nėra vieši')"
        :description="hiddenMeetingsDescription"
        :icon="Lock"
        data-testid="institution-meetings-hidden"
      />
      <EmptyState
        v-else
        :icon="CalendarIcon"
        :title="entityText('none', 'meeting')"
        :description="$t('meetings.institution.empty_description')"
        :action-label="canRecordMeeting ? $t('Fiksuoti posėdį') : undefined"
        data-testid="institution-meetings-empty"
        @action="$emit('record-meeting')"
      />
    </OverviewSection>

    <OverviewSection
      v-if="successions?.length"
      variant="home"
      :title="$t('institutions.succession.title')"
      :icon="GitBranch"
      data-testid="institution-successions"
    >
      <template v-if="canManage" #actions>
        <SectionHeaderAction
          :icon="Plus"
          :label="$t('institutions.succession.link')"
          @click="$emit('link-predecessor')"
        />
      </template>
      <InstitutionSuccessionTimeline
        :events="successions"
        :can-manage="Boolean(canManage)"
        @unlink="$emit('unlink-predecessor', $event)"
      />
    </OverviewSection>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
  Calendar as CalendarIcon,
  GitBranch,
  GraduationCap,
  Lock,
  Plus,
  UserCheck,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import PeopleContactList from '@/Components/Avatars/PeopleContactList.vue';
import MeetingCard from '@/Components/Meetings/MeetingCard.vue';
import { EmptyState, OverviewSection, SectionHeaderAction } from '@/Components/Patterns';
import type { DutyWithUsers, UserWithPivot } from '@/Types/DutyAssignment';
import type {
  InstitutionOverviewData,
  InstitutionPageData,
  InstitutionSuccessionEvent,
  LinkedInstitution,
} from '@/Types/InstitutionPage';
import { entityText } from '@/Utils/entityText';

import InstitutionDutiesSection from './InstitutionDutiesSection.vue';
import InstitutionSuccessionTimeline from './InstitutionSuccessionTimeline.vue';

const props = defineProps<{
  institution: InstitutionPageData;
  overview: InstitutionOverviewData;
  /** Bounded preview; the full list lives in Pareigybės. */
  duties?: DutyWithUsers[] | null;
  /** Programmes a study programme committee looks after. */
  studyPrograms?: { id: string; name: string; degree: string; can_update: boolean }[];
  successions?: InstitutionSuccessionEvent[];
  canManage?: boolean;
  canCreateDuty?: boolean;
  canRecordMeeting?: boolean;
  /** Whether a Posėdžiai tab exists for "Visi posėdžiai" to open. */
  meetingsTab?: boolean;
  upcomingMeeting?: import('@/Types/InstitutionPage').InstitutionPageMeeting | null;
}>();

defineEmits<{
  'navigate-tab': [tab: string];
  assign: [duty: DutyWithUsers];
  'edit-term': [duty: DutyWithUsers, user: UserWithPivot];
  'record-meeting': [];
  'link-predecessor': [];
  'unlink-predecessor': [institution: LinkedInstitution];
}>();

const isArchived = computed(() => props.institution.is_active === false);
const showDuties = computed(
  () => Boolean(props.duties) && (!isArchived.value || Boolean(props.duties?.length)),
);
const secretaries = computed(() => (isArchived.value ? [] : (props.institution.secretaries ?? [])));
const hiddenMeetingsDescription = computed(() =>
  $t(
    'Šios institucijos posėdžiai nėra vieši, todėl jų čia nematai. Jei reikia informacijos apie posėdžius, susisiek su institucijos nariais ar koordinatoriais – jie nurodyti viršuje.',
  ),
);

const recentMeetings = computed(() =>
  [...props.overview.recentMeetings]
    .sort((a, b) => new Date(b.start_time).getTime() - new Date(a.start_time).getTime())
    .slice(0, 3),
);

const displayMeetings = computed(() => [
  ...(props.upcomingMeeting ? [props.upcomingMeeting] : []),
  ...recentMeetings.value.slice(0, props.upcomingMeeting ? 2 : 3),
]);
</script>
