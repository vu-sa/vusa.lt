<template>
  <div class="calendar-event-page">
    <!-- Hero: full-bleed editorial hero with breadcrumbs, date plate, tag, and display title -->
    <EventHero :event :is-meeting="!!meeting">
      <template #actions>
        <EventActions
          :registration-url
          :facebook-url="event.facebook_url"
          :share-title="eventTitle"
          :is-past
          :is-live
        />
      </template>
    </EventHero>

    <div class="mx-auto max-w-7xl px-5 py-8 sm:px-6 sm:py-12 lg:px-8 lg:py-16">
      <!-- Two Column Layout: 20rem sidebar matches v0 reference (.design-reference/v0/app/renginiai/[slug]/page.tsx) -->
      <div class="grid gap-10 lg:grid-cols-[1fr_20rem] lg:gap-14">
        <!-- Main Content -->
        <div class="order-last min-w-0 space-y-10 lg:order-none">
          <!-- Description / Rich Content -->
          <!-- v-html: sanitized on write (Calendar::sanitizedHtmlTranslations) -->
          <div v-if="event.description" class="rc-prose max-w-none" v-html="event.description" />

          <!-- Agenda: present only when this event stands for a meeting. -->
          <section v-if="meeting">
            <!-- PublicAgendaList draws its own top line. -->
            <SectionHeading
              :title="$t('Darbotvarkė')"
              :rule="meeting.is_publicly_visible || meeting.agenda_items.length === 0"
              class="mb-5"
            >
              <template v-if="meeting.is_publicly_visible && !isPast" #trailing>
                <Link
                  :href="meetingUrl"
                  class="font-bold text-brand transition-colors hover:text-foreground"
                >
                  {{ $t('Posėdžio puslapis') }}
                </Link>
              </template>
            </SectionHeading>

            <template v-if="meeting.is_publicly_visible">
              <AgendaOutline :items="meeting.agenda_items" :is-upcoming="!isPast" />
              <Button v-if="isPast" as-child voice="brand" variant="outline" class="mt-6">
                <Link :href="meetingUrl">
                  {{ $t('Sprendimai ir balsavimai') }}
                  <IFluentArrowRight20Regular class="size-4" />
                </Link>
              </Button>
            </template>
            <!-- No meeting page to send the reader to, so the decisions are shown here. -->
            <PublicAgendaList
              v-else
              :items="meeting.agenda_items"
              :requires-student-perspective="meeting.requires_student_perspective"
              :is-upcoming="!isPast"
              :show-heading="false"
            />
          </section>

          <!-- Image Gallery Section -->
          <section v-if="normalizedImages.length > 1">
            <SectionHeading
              :title="$t('Nuotraukos')"
              :count="normalizedImages.length"
              class="mb-6"
            />
            <PhotoGalleryGridDisplay :element="photoGalleryElement" />
          </section>

          <!-- Article Bottom Action Bar -->
          <div class="border-t border-border pt-6">
            <Link
              :href="route('calendar.list', { lang: locale })"
              class="inline-flex items-center gap-2 text-xs font-bold tracking-wider text-foreground uppercase transition-colors hover:text-brand"
            >
              <IFluentArrowLeft20Regular class="size-4" />
              {{ $t('Visi renginiai') }}
            </Link>
          </div>
        </div>

        <!-- Sidebar. Ordered first on a phone: when the event is (and where) is what a
           visitor came for, and below a long description it was never seen. -->
        <aside :aria-label="$t('Informacija')" class="order-first lg:order-none">
          <!-- top-28 clears the fixed main navigation (see MainNavigation.vue) -->
          <div class="lg:sticky lg:top-28">
            <EventDetailsCard :event :google-link :documents="meeting?.documents" />
          </div>
        </aside>
      </div>
    </div>

    <!-- Related events: 3-column card grid -->
    <section v-if="otherEvents.length" class="border-t border-border bg-secondary/40">
      <div class="mx-auto max-w-7xl px-5 py-14 sm:px-6 lg:px-8 lg:py-20">
        <div class="flex items-end justify-between border-b border-border pb-5">
          <div>
            <span class="u-eyebrow">{{ $t('Nepraleisk') }}</span>
            <h2
              class="u-display mt-2 text-2xl font-bold tracking-tight text-foreground sm:text-3xl"
            >
              {{ $t('Kiti renginiai') }}
            </h2>
          </div>
          <Link
            :href="route('calendar.list', { lang: locale })"
            class="hidden items-center gap-2 text-xs font-bold tracking-wider text-foreground uppercase transition-colors hover:text-brand sm:inline-flex"
          >
            {{ $t('Visi renginiai') }}
            <IFluentArrowRight20Regular class="size-4" />
          </Link>
        </div>

        <ul class="grid gap-x-8 gap-y-10 pt-10 sm:grid-cols-2 lg:grid-cols-3">
          <li v-for="otherEvent in otherEvents" :key="otherEvent.id">
            <Link
              :href="getCalendarEvent2Route(otherEvent, locale)"
              class="group flex h-full flex-col"
            >
              <div class="relative aspect-[16/9] overflow-hidden border border-border bg-secondary">
                <MediaImage
                  v-if="otherEventImage(otherEvent)"
                  :image="otherEvent.main_image_media"
                  sizes="(min-width: 1280px) 384px, (min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                  :src="otherEventImage(otherEvent)"
                  alt=""
                  class="h-full w-full object-cover transition-transform duration-400 group-hover:scale-103"
                  loading="lazy"
                />
                <div
                  v-else
                  class="flex h-full w-full items-center justify-center bg-secondary text-muted-foreground/40"
                >
                  <IFluentCalendarLtr24Regular class="size-10" />
                </div>
                <span
                  v-if="otherEventTag(otherEvent)"
                  class="absolute top-0 left-0 border-r border-b border-border bg-background/90 px-2.5 py-1 text-2xs font-bold tracking-wider text-brand uppercase"
                >
                  {{ otherEventTag(otherEvent) }}
                </span>
              </div>
              <time
                v-if="otherEventDate(otherEvent)"
                :datetime="formatDate(otherEvent.date)"
                class="mt-4 text-xs font-bold tracking-[0.18em] text-muted-foreground uppercase"
              >
                {{ otherEventDate(otherEvent) }}
              </time>
              <h3
                class="mt-2 text-lg leading-snug font-bold text-pretty text-foreground transition-colors group-hover:text-brand"
              >
                {{ otherEvent.title }}
              </h3>
            </Link>
          </li>
        </ul>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { usePage, Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';
import IFluentArrowLeft20Regular from '~icons/fluent/arrow-left-20-regular';
import IFluentArrowRight20Regular from '~icons/fluent/arrow-right-20-regular';
import IFluentCalendarLtr24Regular from '~icons/fluent/calendar-ltr-24-regular';

import MediaImage from '@/Components/Brand/MediaImage.vue';
import { SectionHeading } from '@/Components/Public/Base';
import EventActions from '@/Components/Public/Calendar/EventActions.vue';
import EventDetailsCard from '@/Components/Public/Calendar/EventDetailsCard.vue';
import EventHero from '@/Components/Public/Calendar/EventHero.vue';
import AgendaOutline from '@/Components/Public/Meetings/AgendaOutline.vue';
import PublicAgendaList from '@/Components/Public/PublicAgendaList.vue';
import type { PublicMeetingDocument } from '@/Components/Public/PublicMeetingDocuments.vue';
import PhotoGalleryGridDisplay from '@/Components/RichContent/RCPhotoGalleryGrid/PhotoGalleryGridDisplay.vue';
import Button from '@/Components/ui/button/Button.vue';
import { usePageBreadcrumbs, BreadcrumbHelpers } from '@/Composables/useBreadcrumbsUnified';
import { useEventStatus } from '@/Composables/useEventStatus';
import type { CalendarEventData } from '@/Types/api';
import type { PhotoGalleryGrid } from '@/Types/contentParts';
import { LocaleEnum } from '@/Types/enums';
import { formatDate, formatDateWith } from '@/Utils/dateTime';
import { getCalendarEvent2Route } from '@/Utils/Route';

const props = defineProps<{
  event: CalendarEventData;
  calendar: CalendarEventData[];
  googleLink: string;
  /**
   * Set only when this event announces a meeting — the agenda and the paperwork then live on
   * the same page as the announcement instead of three places at once.
   */
  meeting?: {
    id: string;
    start_time: string;
    agenda_items: App.Entities.AgendaItem[];
    requires_student_perspective: boolean;
    documents: PublicMeetingDocument[];
    institution: { id: string; name: string; alias: string } | null;
    /** Settings-only — see Meeting::isPubliclyVisible(). A published event still shows the
     * agenda above regardless; this only gates the link through to the meeting page. */
    is_publicly_visible: boolean;
  } | null;
}>();

const page = usePage();
const locale = computed(() => (page.props.app.locale ?? LocaleEnum.LT) as LocaleEnum);

const eventTitle = computed(() => props.event.title);

// Set up breadcrumbs in band placement
usePageBreadcrumbs(
  () =>
    BreadcrumbHelpers.publicContent([
      BreadcrumbHelpers.createRouteBreadcrumb(
        'Kalendorius',
        'calendar.list',
        { lang: locale.value },
        IFluentCalendarLtr24Regular,
      ),
      BreadcrumbHelpers.createBreadcrumbItem(eventTitle.value),
    ]),
  { placement: 'band' },
);

const { isPast, isLive } = useEventStatus(
  () => props.event,
  () => !!props.meeting,
);

const meeting = computed(() => props.meeting ?? null);

const meetingUrl = computed(() =>
  route('publicMeetings.show', {
    meeting: meeting.value?.id,
    lang: locale.value,
    subdomain: page.props.tenant?.subdomain || 'www',
  }),
);

/** The call-to-action URL is stored as `cto_url`, not `url`. */
const registrationUrl = computed(() => (props.event.cto_url ? String(props.event.cto_url) : null));

/** The server already hands these over soonest-first; take top 3 for editorial grid. */
const otherEvents = computed(() =>
  props.calendar.filter((other) => other.id !== props.event.id).slice(0, 3),
);

const otherEventImage = (event: CalendarEventData): string | null =>
  event.main_image_url || event.images?.[0]?.url || null;

const otherEventTag = (ev: CalendarEventData): string | null =>
  ev.event_type?.name ?? ev.tenant?.shortname ?? null;

const otherEventDate = (ev: CalendarEventData): string =>
  formatDateWith(
    ev.date,
    { weekday: 'short', month: 'short', day: 'numeric' },
    { locale: locale.value },
  );

const normalizedImages = computed(() => props.event.images ?? []);

// The RC photo gallery grid owns the lightbox — feed it the same shape a Tiptap-authored block would.
const photoGalleryElement = computed<PhotoGalleryGrid>(() => ({
  json_content: normalizedImages.value.map((image, index) => ({
    src: image.url,
    image_media: image,
    alt: image.alt || `${eventTitle.value} ${index + 1}`,
  })),
  options: { showLightbox: true, columns: '3', gap: 'medium' },
}));
</script>
