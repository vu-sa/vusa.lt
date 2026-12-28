<template>
  <div class="u-panel" data-slot="event-details-card">
    <!-- Header -->
    <div class="border-b border-border px-5 py-4">
      <span class="u-eyebrow">{{ $t('Informacija') }}</span>
    </div>

    <!-- Facts list -->
    <dl class="divide-y divide-border">
      <!-- When -->
      <div class="relative py-4 pr-5 pl-12">
        <dt class="text-2xs font-bold tracking-[0.14em] text-muted-foreground uppercase">
          <IFluentCalendarLtr20Regular class="absolute top-4.5 left-5 size-4 text-brand" />
          {{ $t('Data') }}
        </dt>
        <dd class="mt-0.5 text-sm font-semibold text-foreground">
          <EventDateLabel
            :start="event.date"
            :end="event.end_date"
            :label="dateSpan.primary"
            :locale
            :date-only="event.is_all_day"
          />
        </dd>
        <dd
          v-if="dateSpan.secondary"
          :aria-hidden="hasTimedRange || undefined"
          class="mt-0.5 text-xs text-muted-foreground"
        >
          {{ dateSpan.secondary }}
        </dd>
      </div>

      <!-- Where -->
      <div v-if="event.is_remote" class="relative py-4 pr-5 pl-12">
        <dt class="text-2xs font-bold tracking-[0.14em] text-muted-foreground uppercase">
          <IFluentGlobe20Regular class="absolute top-4.5 left-5 size-4 text-brand" />
          {{ $t('Vieta') }}
        </dt>
        <dd class="mt-0.5 text-sm font-semibold text-foreground">
          {{ $t('Nuotolinis renginys') }}
        </dd>
        <dd v-if="joinUrl" class="mt-2">
          <a
            :href="safeHref(joinUrl)"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 text-xs font-bold tracking-wide text-brand uppercase hover:underline"
          >
            <IFluentOpen20Regular class="size-3.5" />
            {{ $t('Prisijungti') }}
          </a>
        </dd>
      </div>

      <div v-else-if="location" class="relative py-4 pr-5 pl-12">
        <dt class="text-2xs font-bold tracking-[0.14em] text-muted-foreground uppercase">
          <IFluentLocation20Regular class="absolute top-4.5 left-5 size-4 text-brand" />
          {{ $t('Vieta') }}
        </dt>
        <dd class="mt-0.5 text-sm font-semibold text-foreground">
          {{ location }}
        </dd>

        <dd class="mt-2">
          <a
            :href="googleMapsUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 text-xs font-bold tracking-wide text-brand uppercase hover:underline"
          >
            <IFluentOpen20Regular class="size-3.5" />
            {{ $t('Žiūrėti žemėlapyje') }}
          </a>
        </dd>
      </div>

      <!-- Who -->
      <div v-if="organizer" class="relative py-4 pr-5 pl-12">
        <dt class="text-2xs font-bold tracking-[0.14em] text-muted-foreground uppercase">
          <IFluentPeopleTeam20Regular class="absolute top-4.5 left-5 size-4 text-brand" />
          {{ $t('Organizatorius') }}
        </dt>
        <dd class="mt-0.5 text-sm font-semibold text-foreground">
          {{ organizer }}
        </dd>
      </div>

      <!-- Papers of the meeting this event announces -->
      <div v-if="documents?.length" class="relative py-4 pr-5 pl-12">
        <dt class="text-2xs font-bold tracking-[0.14em] text-muted-foreground uppercase">
          <IFluentDocument20Regular class="absolute top-4.5 left-5 size-4 text-brand" />
          {{ $t('Dokumentai') }}
        </dt>
        <dd class="mt-1">
          <PublicMeetingDocuments :documents compact />
        </dd>
      </div>
    </dl>

    <!-- Actions footer -->
    <div v-if="hasActions" class="flex flex-col gap-2 border-t border-border p-4">
      <Button
        v-if="effectiveRegistrationUrl && !isPast"
        as="a"
        :href="safeHref(effectiveRegistrationUrl)"
        target="_blank"
        rel="noopener noreferrer"
        variant="brand"
        size="lg"
        class="w-full justify-center"
      >
        <IFluentPlay20Filled v-if="isLive" class="size-4" />
        <IFluentTicket20Regular v-else class="size-4" />
        {{ $t('Dalyvauk!') }}
      </Button>

      <Button
        v-if="googleLink && !isPast"
        as="a"
        :href="googleLink"
        target="_blank"
        rel="noopener noreferrer"
        variant="outline"
        voice="brand"
        size="lg"
        class="w-full justify-center"
      >
        <IFluentCalendarAdd20Regular class="size-4" />
        {{ $t('Į kalendorių') }}
      </Button>

      <Button
        v-if="event.facebook_url"
        as="a"
        :href="safeHref(event.facebook_url)"
        target="_blank"
        rel="noopener noreferrer"
        variant="outline"
        voice="brand"
        size="lg"
        class="w-full justify-center"
      >
        <ISimpleIconsFacebook class="size-4" />
        <span>Facebook</span>
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';
import IFluentCalendarAdd20Regular from '~icons/fluent/calendar-add-20-regular';
import IFluentCalendarLtr20Regular from '~icons/fluent/calendar-ltr-20-regular';
import IFluentDocument20Regular from '~icons/fluent/document-20-regular';
import IFluentGlobe20Regular from '~icons/fluent/globe-20-regular';
import IFluentLocation20Regular from '~icons/fluent/location-20-regular';
import IFluentOpen20Regular from '~icons/fluent/open-20-regular';
import IFluentPeopleTeam20Regular from '~icons/fluent/people-team-20-regular';
import IFluentPlay20Filled from '~icons/fluent/play-20-filled';
import IFluentTicket20Regular from '~icons/fluent/ticket-20-regular';
import ISimpleIconsFacebook from '~icons/simple-icons/facebook';

import PublicMeetingDocuments, {
  type PublicMeetingDocument,
} from '@/Components/Public/PublicMeetingDocuments.vue';
import Button from '@/Components/ui/button/Button.vue';
import { useEventStatus } from '@/Composables/useEventStatus';
import type { CalendarEventData } from '@/Types/api';
import { LocaleEnum } from '@/Types/enums';
import { formatEventDateSpan, parseDate } from '@/Utils/dateTime';
import { safeHref } from '@/Utils/safeHref';

import EventDateLabel from './EventDateLabel.vue';

const props = defineProps<{
  event: CalendarEventData;
  googleLink?: string | null;
  registrationUrl?: string | null;
  documents?: PublicMeetingDocument[];
}>();

const page = usePage();
const locale = computed(() => (page.props.app.locale ?? LocaleEnum.LT) as LocaleEnum);

const { isLive, isPast } = useEventStatus(() => props.event);

const location = computed(() => (props.event.location ? String(props.event.location) : ''));
const organizer = computed(() =>
  props.event.organizer
    ? String(props.event.organizer)
    : props.event.tenant?.fullname || props.event.tenant?.shortname || '',
);
/** The call-to-action URL doubles as the join link for a remote event. */
const joinUrl = computed(() => (props.event.cto_url ? String(props.event.cto_url) : ''));
const effectiveRegistrationUrl = computed(
  () => props.registrationUrl ?? (props.event.cto_url ? String(props.event.cto_url) : null),
);

const dateSpan = computed(() =>
  formatEventDateSpan(props.event.date, props.event.end_date, {
    allDay: props.event.is_all_day,
    locale: locale.value,
  }),
);

const hasTimedRange = computed(() => {
  const start = parseDate(props.event.date);
  const end = parseDate(props.event.end_date);
  return !props.event.is_all_day && !!start && !!end && end > start;
});

const googleMapsUrl = computed(
  () => `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(location.value)}`,
);

const hasActions = computed(
  () =>
    Boolean(effectiveRegistrationUrl.value && !isPast.value) ||
    Boolean(props.googleLink && !isPast.value) ||
    Boolean(props.event.facebook_url),
);
</script>
