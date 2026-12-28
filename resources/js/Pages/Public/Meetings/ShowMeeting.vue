<template>
  <div class="meeting-page">
    <PageTitleBand size="md">
      <span class="normal-case"
        ><span class="sr-only">{{ institution.name }}, </span
        >{{ formatMeetingDateTime(meeting) }}</span
      >
      <template #breadcrumbs>
        <PublicBreadcrumbs variant="inline" />
      </template>
      <template #eyebrow>
        <InertiaLink
          :href="institutionUrl"
          class="no-underline transition-colors hover:text-foreground"
        >
          {{ institution.name }}
        </InertiaLink>
      </template>
      <template #lead>
        <div>
          <EyebrowLabel as="h2" class="mb-2.5 text-muted-foreground">
            {{ $t('Studentų atstovai') }}
          </EyebrowLabel>
          <ul v-if="representatives.length > 0" class="flex flex-wrap gap-x-6 gap-y-3">
            <li v-for="user in representatives" :key="user.id" class="flex items-center gap-2.5">
              <img
                v-if="user.profile_photo_path"
                :src="user.profile_photo_path"
                alt=""
                class="size-8 border border-border object-cover"
                loading="lazy"
              />
              <span class="text-sm text-foreground">{{ user.name }}</span>
            </li>
          </ul>
          <p v-else class="text-sm text-muted-foreground">
            {{ $t('Atstovai nežinomi') }}
          </p>
        </div>
      </template>
      <template v-if="requiresStudentPerspective" #actions>
        <Button voice="brand" variant="outline" size="sm" @click="showInfoModal = true">
          <IFluentInfo16Regular class="size-4" />
          {{ $t('Apie balsavimo skaidrumą') }}
        </Button>
      </template>
    </PageTitleBand>

    <section class="mx-auto max-w-7xl px-5 py-8 sm:px-6 sm:py-12 lg:px-8">
      <div class="max-w-3xl space-y-10">
        <section>
          <SectionHeading
            :title="$t('Darbotvarkė')"
            :rule="allAgendaItems.length === 0"
            class="mb-4"
          />
          <PublicAgendaList
            :items="allAgendaItems"
            :requires-student-perspective
            :is-upcoming
            :show-heading="false"
          />
        </section>

        <section v-if="documents.length">
          <SectionHeading :title="$t('Dokumentai')" :rule="false" class="mb-4" />
          <PublicMeetingDocuments :documents />
        </section>

        <nav
          v-if="previousMeeting || nextMeeting"
          :aria-label="$t('Kiti posėdžiai')"
          class="flex items-center justify-between gap-4 border-t border-border pt-6"
        >
          <InertiaLink
            v-if="previousMeeting"
            :href="meetingUrl(previousMeeting.id)"
            class="group flex items-center gap-3"
          >
            <IFluentArrowLeft20Regular
              class="size-4 shrink-0 text-muted-foreground transition-colors group-hover:text-brand"
            />
            <div class="text-left">
              <span class="block text-xs tracking-wider text-muted-foreground uppercase">{{
                $t('Ankstesnis posėdis')
              }}</span>
              <span
                class="block text-sm font-medium text-foreground transition-colors group-hover:text-brand"
              >
                {{ formatMeetingDateTime(previousMeeting) }}
              </span>
            </div>
          </InertiaLink>
          <div v-else />

          <InertiaLink
            v-if="nextMeeting"
            :href="meetingUrl(nextMeeting.id)"
            class="group ml-auto flex items-center gap-3"
          >
            <div class="text-right">
              <span class="block text-xs tracking-wider text-muted-foreground uppercase">{{
                $t('Kitas posėdis')
              }}</span>
              <span
                class="block text-sm font-medium text-foreground transition-colors group-hover:text-brand"
              >
                {{ formatMeetingDateTime(nextMeeting) }}
              </span>
            </div>
            <IFluentArrowRight20Regular
              class="size-4 shrink-0 text-muted-foreground transition-colors group-hover:text-brand"
            />
          </InertiaLink>
        </nav>
      </div>
    </section>

    <PublicVotingExplainerModal v-model:open="showInfoModal" />

    <FeedbackPopover />
  </div>
</template>

<script setup lang="ts">
import { usePage, Link as InertiaLink } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ref, computed } from 'vue';
import IFluentArrowLeft20Regular from '~icons/fluent/arrow-left-20-regular';
import IFluentArrowRight20Regular from '~icons/fluent/arrow-right-20-regular';
import IFluentInfo16Regular from '~icons/fluent/info-16-regular';
import IFluentPeople24Regular from '~icons/fluent/people-24-regular';

import { EyebrowLabel, PageTitleBand, SectionHeading } from '@/Components/Public/Base';
import FeedbackPopover from '@/Components/Public/FeedbackPopover.vue';
import PublicAgendaList from '@/Components/Public/PublicAgendaList.vue';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import PublicMeetingDocuments, {
  type PublicMeetingDocument,
} from '@/Components/Public/PublicMeetingDocuments.vue';
import PublicVotingExplainerModal from '@/Components/Public/PublicVotingExplainerModal.vue';
import { Button } from '@/Components/ui/button';
import { usePageBreadcrumbs, BreadcrumbHelpers } from '@/Composables/useBreadcrumbsUnified';
import { formatMeetingDateTime } from '@/Utils/MeetingDisplay';

const props = withDefaults(
  defineProps<{
    meeting: App.Entities.Meeting;
    institution: { id: string; name: string };
    representatives: Array<{ id: string; name: string; profile_photo_path: string | null }>;
    previousMeeting?: { id: string; start_time: string; type?: string | null } | null;
    nextMeeting?: { id: string; start_time: string; type?: string | null } | null;
    documents?: PublicMeetingDocument[];
    /** False for VU SA's own bodies — see Meeting::requiresStudentPerspective(). */
    requiresStudentPerspective?: boolean;
    calendarEvent?: { id: number; title: string; date: string } | null;
  }>(),
  {
    previousMeeting: null,
    nextMeeting: null,
    documents: () => [],
    requiresStudentPerspective: true,
    calendarEvent: null,
  },
);

const page = usePage();
const showInfoModal = ref(false);

const isUpcoming = computed(() => new Date(props.meeting.start_time) > new Date());
const allAgendaItems = computed(() => props.meeting.agenda_items || []);

const routeContext = computed(() => ({
  lang: page.props.app.locale,
  subdomain: page.props.tenant?.subdomain || 'www',
}));

const institutionUrl = computed(() =>
  route('contacts.institution', { institution: props.institution.id, ...routeContext.value }),
);
const meetingUrl = (id: string) =>
  route('publicMeetings.show', { meeting: id, ...routeContext.value });

usePageBreadcrumbs(
  () => [
    BreadcrumbHelpers.createRouteBreadcrumb(
      props.institution.name,
      'contacts.institution',
      { institution: props.institution.id, ...routeContext.value },
      IFluentPeople24Regular,
    ),
    BreadcrumbHelpers.createBreadcrumbItem(formatMeetingDateTime(props.meeting), undefined),
  ],
  { placement: 'band' },
);
</script>
