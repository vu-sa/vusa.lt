<template>
  <div class="institution-page">
    <!-- Hero Section based on v0 redesign -->
    <section :class="availableDetails.length === 0 && 'border-b border-border'">
      <div
        class="mx-auto max-w-7xl px-5 py-12 sm:px-6 lg:px-8 lg:py-16"
        :class="institution.image_url ? 'grid grid-cols-1 gap-x-10 gap-y-0 lg:grid-cols-[1.1fr_0.9fr] lg:gap-x-16' : ''"
      >
        <div class="flex flex-col justify-center">
          <!-- Inline Breadcrumbs -->
          <div class="mb-8">
            <PublicBreadcrumbs variant="inline" />
          </div>

          <!-- Title lockup with border-l-2 border-brand -->
          <div class="border-l-2 border-brand pl-5 sm:pl-7">
            <span class="block text-xs font-bold uppercase tracking-[0.28em] text-brand">
              {{ institution.tenant?.shortname ?? $t('Kontaktai') }}
            </span>
            <h1 :class="institutionTitleClass">
              {{ institution.name }}
            </h1>
          </div>
        </div>

        <!-- Right-column photo card (photo only, no text or logo) -->
        <div
          v-if="institution.image_url"
          class="relative mt-8 flex aspect-4/3 overflow-hidden border border-border bg-muted/20 lg:mt-0 lg:max-h-[30rem]"
        >
          <MediaImage
            :image="institution.image_media"
            sizes="(min-width: 1280px) 518px, (min-width: 1024px) 45vw, calc(100vw - 48px)"
            :src="institution.image_url"
            :alt="institution.name"
            class="size-full object-cover contrast-105"
            :style="{ objectPosition: institution.image_focal_point ?? '50% 30%' }" />
        </div>

        <div v-if="institution.description" class="mt-6 max-w-3xl pl-5 sm:pl-7 lg:col-span-2 lg:mt-3">
          <!-- v-html: sanitized on write (Institution::sanitizedHtmlTranslations) -->
          <div
            :class="[
              'typography text-base leading-relaxed text-muted-foreground',
              hasLongDescription && !showFullDescription && 'line-clamp-8',
            ]"
            v-html="institution.description"
          />
          <button
            v-if="hasLongDescription"
            type="button"
            class="mt-4 text-sm font-bold text-brand underline decoration-brand/40 underline-offset-4 transition-colors hover:decoration-brand"
            :aria-expanded="showFullDescription"
            @click="showFullDescription = !showFullDescription"
          >
            {{ showFullDescription ? $t('Rodyti mažiau') : $t('Skaityti daugiau') }}
          </button>
        </div>
      </div>
    </section>

    <section v-if="availableDetails.length > 0">
      <RuledGrid :columns="detailColumns" align="center" top-rule="cells" class="mx-auto max-w-7xl">
        <component
          :is="item.href ? 'a' : 'div'"
          v-for="item in availableDetails"
          :key="item.label"
          :href="safeHref(item.href)"
          :target="item.external ? '_blank' : undefined"
          :rel="item.external ? 'noopener noreferrer' : undefined"
          :class="[
            'flex flex-col p-6 text-left sm:p-8',
            item.href && 'group transition-colors hover:bg-secondary/40 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
          ]"
        >
          <component :is="item.icon" class="size-5 text-brand" />
          <p class="mt-4 text-xs font-bold uppercase tracking-wider text-muted-foreground">
            {{ item.label }}
          </p>
          <p class="mt-1 text-base sm:text-lg font-bold text-foreground group-hover:text-brand transition-colors break-words">
            {{ item.value }}
          </p>
          <p v-if="item.sub" class="mt-1 text-xs text-muted-foreground">
            {{ item.sub }}
          </p>
        </component>
      </RuledGrid>

      <!-- Separator line with generous margin below contact details -->
      <div class="mt-10 sm:mt-14 border-b border-border mb-4 sm:mb-6" />
    </section>

    <!-- Main Content: Duty Tabs & Contacts -->
    <section class="mx-auto max-w-7xl px-5 py-8 sm:px-6 sm:py-12 lg:px-8">
      <!-- Duty Type Tabs for Padalinys -->
      <div v-if="dutyTypeTabs && dutyTypeTabs.length > 1" class="mb-8 flex flex-wrap items-center gap-2">
        <SmartLink
          v-for="tab in dutyTypeTabs"
          :key="tab.slug"
          :href="tab.href"
          preserve-scroll
          :class="[
            'inline-flex h-8 items-center justify-center px-3.5 text-xs font-bold uppercase tracking-wider transition-colors',
            activeDutyTypeTab === tab.slug
              ? 'bg-brand-fill text-brand-foreground'
              : 'text-muted-foreground hover:text-foreground hover:bg-transparent',
          ]"
        >
          {{ tab.label }}
        </SmartLink>
      </div>

      <!-- Contacts section -->
      <div>
        <div class="mb-8 flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
          <div>
            <h2 class="u-display text-2xl font-bold uppercase tracking-tight text-foreground sm:text-3xl">
              {{ $t('Kontaktai') }}
            </h2>
          </div>
          <SmartLink
            v-if="board"
            :href="board.url"
            class="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-brand transition-colors hover:text-foreground"
          >
            {{ $t('Valdybos puslapis') }}
            <IFluentArrowRight16Regular class="size-4" />
          </SmartLink>
          <div
            v-if="showLanguageFilter"
            role="group"
            :aria-label="$t('Kuravimo kalba')"
            data-testid="contact-language-filter"
            class="flex flex-wrap gap-x-5"
          >
            <button
              v-for="option in languageOptions"
              :key="option.value"
              type="button"
              :aria-pressed="contactLanguage === option.value"
              :class="[
                'inline-flex min-h-11 items-center border-b-2 text-sm font-bold transition-colors',
                contactLanguage === option.value
                  ? 'border-brand text-foreground'
                  : 'border-transparent text-muted-foreground hover:text-foreground',
              ]"
              @click="contactLanguage = option.value"
            >
              {{ option.label }}
            </button>
          </div>
        </div>

        <!-- Empty state -->
        <EmptyContactsState
          v-if="!hasAnyContacts"
          :student-rep-form-info
        />

        <div v-else-if="shownSections.length > 0" data-testid="curator-sections">
          <section
            v-for="section in shownSections"
            :key="section.key"
            class="grid gap-x-10 gap-y-4 border-t border-border py-6 lg:grid-cols-[16rem_minmax(0,1fr)]"
          >
            <div>
              <h3 class="text-lg font-bold leading-tight text-foreground">
                {{ sectionTitle(section) }}
              </h3>
              <p v-if="section.kind === 'program' && studyLevelLabel(section.degree)" class="mt-1 text-sm text-muted-foreground">
                {{ studyLevelLabel(section.degree) }}
              </p>
            </div>
            <div class="grid content-start gap-3 sm:grid-cols-2">
              <ContactCard
                v-for="person in section.people"
                :key="person.contact.id"
                :contact="person.contact"
                :duties="(person.contact.duties ?? []) as ContactDuty[]"
                :section
                compact
              />
            </div>
          </section>
        </div>

        <div v-else :class="contactGridClass">
          <ContactCard
            v-for="contact in shownContacts"
            :key="contact.id"
            :contact
            :duties="(contact.duties ?? []) as ContactDuty[]"
          />
        </div>
      </div>
    </section>

    <!-- Meetings Section -->
    <section v-if="hasMeetings" class="mx-auto max-w-7xl px-5 py-8 sm:px-6 sm:py-12 lg:px-8 border-t border-border">
      <Collapsible v-model:open="showMeetings">
        <!-- Section header -->
        <div class="mb-6 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <h2 class="u-display text-2xl font-bold uppercase tracking-tight text-foreground sm:text-3xl">
              {{ $t('Posėdžiai') }}
            </h2>

            <!-- Info button -->
            <TooltipProvider>
              <Tooltip>
                <TooltipTrigger as-child>
                  <Button
                    voice="brand"
                    variant="ghost"
                    size="sm"
                    class="size-7 p-0 text-muted-foreground hover:text-foreground"
                    :aria-label="$t('Apie balsavimo skaidrumą')"
                    @click.stop="showInfoModal = true"
                  >
                    <IFluentInfo16Regular class="size-4" />
                  </Button>
                </TooltipTrigger>
                <TooltipContent>{{ $t('Apie balsavimo skaidrumą') }}</TooltipContent>
              </Tooltip>
            </TooltipProvider>
          </div>

          <CollapsibleTrigger as-child>
            <Button
              voice="brand"
              variant="ghost"
              size="sm"
              class="size-8 p-0"
              :aria-label="$t(showMeetings ? 'Suskleisti' : 'Išskleisti')"
            >
              <IFluentChevronDown16Regular
                class="size-4 transition-transform duration-200"
                :class="{ 'rotate-180': !showMeetings }"
              />
            </Button>
          </CollapsibleTrigger>
        </div>

        <CollapsibleContent>
          <!-- Current academic year -->
          <div v-if="currentYearMeetings" class="mb-6">
            <div class="mb-3 flex items-center gap-2">
              <h3 class="text-sm font-semibold text-muted-foreground">
                {{ currentYearMeetings.year_label }}
              </h3>
              <div class="h-px flex-1 bg-border" />
            </div>
            <div class="space-y-3">
              <MeetingTimelineItem
                v-for="(meeting, index) in currentYearMeetings.meetings"
                :key="meeting.id"
                :vote-alignment="getVoteAlignment(meeting)"
                :is-last="index === currentYearMeetings.meetings.length - 1"
              >
                <MeetingCard :meeting />
              </MeetingTimelineItem>
            </div>
          </div>

          <!-- Previous years toggle -->
          <Button
            v-if="previousYearsMeetings && previousYearsMeetings.length > 0 && !showPreviousYears"
            voice="brand"
            variant="outline"
            size="sm"
            class="mb-4 w-full"
            @click="showPreviousYears = true"
          >
            {{ $t('Rodyti ankstesnius mokslo metus') }}
          </Button>

          <!-- Previous academic years -->
          <div v-if="showPreviousYears && previousYearsMeetings">
            <div
              v-for="yearGroup in previousYearsMeetings"
              :key="yearGroup.year_key"
              class="mb-6"
            >
              <div class="mb-3 flex items-center gap-2">
                <h3 class="text-sm font-semibold text-muted-foreground">
                  {{ yearGroup.year_label }}
                </h3>
                <div class="h-px flex-1 bg-border" />
              </div>
              <div class="space-y-3">
                <MeetingTimelineItem
                  v-for="(meeting, index) in yearGroup.meetings"
                  :key="meeting.id"
                  :vote-alignment="getVoteAlignment(meeting)"
                  :is-last="index === yearGroup.meetings.length - 1"
                >
                  <MeetingCard :meeting />
                </MeetingTimelineItem>
              </div>
            </div>
          </div>
        </CollapsibleContent>
      </Collapsible>
    </section>

    <!-- Info modal -->
    <PublicVotingExplainerModal v-model:open="showInfoModal" />
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';

import MediaImage from '@/Components/Brand/MediaImage.vue';
import { Button } from '@/Components/ui/button';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import ContactCard from '@/Components/Public/ContactWithPhoto.vue';
import EmptyContactsState from '@/Components/Public/EmptyContactsState.vue';
import MeetingCard from '@/Components/Public/MeetingCard.vue';
import PublicVotingExplainerModal from '@/Components/Public/PublicVotingExplainerModal.vue';
import MeetingTimelineItem from '@/Components/Public/MeetingTimelineItem.vue';
import SmartLink from '@/Components/Public/SmartLink.vue';
import { useContactLanguageFilter, type ContactLanguage } from '@/Components/Public/Institutions/useContactLanguageFilter';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import { RuledGrid, type RuledGridColumns } from '@/Components/Brand';
import { usePageBreadcrumbs, BreadcrumbHelpers } from '@/Composables/useBreadcrumbsUnified';
import type { ContactDuty, CuratorSection } from '@/Types/contacts';
import { safeHref } from '@/Utils/safeHref';
import type { StudyLanguage } from '@/Utils/studyLanguages';
import { studyLevelLabel, wholeLevelLabel } from '@/Utils/studyLevels';

import IFluentArrowRight16Regular from '~icons/fluent/arrow-right-16-regular';
import IFluentChevronDown16Regular from '~icons/fluent/chevron-down-16-regular';
import IFluentGlobe24Regular from '~icons/fluent/globe-24-regular';
import IFluentInfo16Regular from '~icons/fluent/info-16-regular';
import IFluentMail24Regular from '~icons/fluent/mail-24-regular';
import IFluentCall24Regular from '~icons/fluent/call-24-regular';
import IFluentClock24Regular from '~icons/fluent/clock-24-regular';
import IFluentLocation24Regular from '~icons/fluent/location-24-regular';
import ISimpleIconsFacebook from '~icons/simple-icons/facebook';
import ISimpleIconsInstagram from '~icons/simple-icons/instagram';

// Draws grid dividers only *between* cards (never on the grid's outer edge): the right
// border is skipped on each row's last column, the bottom border on each column's last row —
// both computed with :nth-last-child so a ragged final row still gets correct edges. `:last-child`
// is excluded from the right border too: when the final row is short (e.g. 3n+2 items), the last
// card lands short of the last column but is still the rightmost card in its row.
const contactGridClass = [
  'grid sm:grid-cols-2 lg:grid-cols-3',
  '[&>*]:border-border',
  'max-sm:[&>*:not(:nth-last-child(-n+1))]:border-b',
  'sm:max-lg:[&>*:not(:nth-child(2n)):not(:last-child)]:border-r sm:max-lg:[&>*:not(:nth-last-child(-n+2))]:border-b',
  'lg:[&>*:not(:nth-child(3n)):not(:last-child)]:border-r lg:[&>*:not(:nth-last-child(-n+3))]:border-b',
].join(' ');

interface AcademicYearGroup {
  year_key: string;
  year_label: string;
  meetings: Array<App.Entities.Meeting>;
}

interface StudentRepFormInfo {
  formPath: string;
  institutionId: string;
  institutionName: string;
}

interface DutyTypeTab {
  label: string;
  slug: string;
  href: string;
}

const $page = usePage();

const props = defineProps<{
  contacts: Array<App.Entities.User & { duties?: Array<ContactDuty> }>;
  institution: App.Entities.Institution;
  currentYearMeetings?: AcademicYearGroup;
  previousYearsMeetings?: Array<AcademicYearGroup>;
  hasMeetings?: boolean;
  studentRepFormInfo?: StudentRepFormInfo | null;
  dutyTypeTabs?: Array<DutyTypeTab>;
  activeDutyTypeTab?: string;
  /** The board whose people are listed, on the Valdyba tab only. */
  board?: { name: string; url: string } | null;
  /** Curators by study programme, once most of them have one; a person repeats under each of theirs. */
  curatorSections?: CuratorSection[] | null;
}>();

const { visible: showLanguageFilter, languages: contactLanguages, language: contactLanguage, filtered: shownContacts, sections } = useContactLanguageFilter(
  () => props.contacts,
  { enabled: () => props.activeDutyTypeTab === 'kuratoriai', locale: () => $page.props.app.locale, sections: () => props.curatorSections },
);

const shownSections = computed(() => {
  const contacts = new Map(props.contacts.map(contact => [contact.id, contact]));

  return sections.value.map(section => ({
    ...section,
    people: section.people.flatMap((person) => {
      const contact = contacts.get(person.contact_id);

      return contact ? [{ ...person, contact }] : [];
    }),
  }));
});

const sectionTitle = (section: CuratorSection): string => {
  if (section.kind === 'level') return wholeLevelLabel(section.degree ?? '');

  return section.kind === 'program' ? section.name ?? '' : $t('Kiti kuratoriai');
};

const languageLabel = (language: StudyLanguage): string => {
  switch (language) {
    case 'lt': return $t('Lietuvių kalba');
    case 'en': return $t('Anglų kalba');
    case 'other': return $t('Kita kalba');
  }
};

const languageOptions = computed<Array<{ value: ContactLanguage; label: string }>>(() => [
  { value: 'all', label: $t('Visi') },
  ...contactLanguages.value.map(value => ({ value, label: languageLabel(value) })),
]);

// Set breadcrumbs
usePageBreadcrumbs(() => {
  const items = [];

  items.push(
    BreadcrumbHelpers.createRouteBreadcrumb(
      'Kontaktai',
      'contacts',
      { subdomain: 'www', lang: $page.props.app.locale },
    ),
  );

  const institutionType = props.institution.types?.[0];
  if (institutionType) {
    items.push(
      BreadcrumbHelpers.createRouteBreadcrumb(
        String(institutionType.title ?? institutionType.slug),
        'contacts.category',
        { subdomain: 'www', lang: $page.props.app.locale, type: institutionType.slug },
      ),
    );
  }

  items.push(
    BreadcrumbHelpers.createBreadcrumbItem(
      String(props.institution.name ?? props.institution.alias),
    ),
  );

  return BreadcrumbHelpers.publicContent(items);
}, { placement: 'band' });

const showMeetings = ref(true);
const showPreviousYears = ref(false);
const showInfoModal = ref(false);
const showFullDescription = ref(false);

const institutionTitleClass = computed(() => [
  'u-display mt-3 font-bold uppercase tracking-tight text-foreground',
  String(props.institution.name).length > 52
    ? 'text-3xl sm:text-4xl lg:text-5xl'
    : 'text-3xl sm:text-5xl',
]);

const hasLongDescription = computed(() =>
  String(props.institution.description ?? '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().length > 520);

// Extract domain from URL for display
const extractDomain = (url: string): string => {
  try {
    const domain = new URL(url).hostname;
    return domain.replace(/^www\./, '');
  }
  catch {
    return url;
  }
};

const extractSocialTag = (url: string, prefix = ''): string => {
  try {
    const parsedUrl = new URL(url.trim());
    const pathSegments = parsedUrl.pathname.split('/').filter(Boolean);
    const tag = pathSegments.at(0) === 'pages' ? pathSegments.at(1) : pathSegments.at(0);

    if (tag && tag !== 'profile.php') {
      return `${prefix}${tag}`;
    }

    if (tag === 'profile.php') {
      return parsedUrl.searchParams.get('id') ?? url.trim();
    }
  }
  catch {
    return url.trim();
  }

  return url.trim();
};

// Available details for mini-card grid (v0 redesign)
const availableDetails = computed(() => {
  const items: Array<{
    icon: unknown;
    label: string;
    value: string;
    sub?: string;
    href?: string;
    external?: boolean;
  }> = [];

  if (props.institution.address) {
    items.push({
      icon: IFluentLocation24Regular,
      label: $t('Adresas'),
      value: props.institution.address,
      href: `https://maps.google.com/?q=${encodeURIComponent(props.institution.address)}`,
      external: true,
    });
  }

  if (props.institution.phone) {
    items.push({
      icon: IFluentCall24Regular,
      label: $t('Telefonas'),
      value: props.institution.phone,
      href: `tel:${props.institution.phone}`,
    });
  }

  if (props.institution.email) {
    items.push({
      icon: IFluentMail24Regular,
      label: $t('El. paštas'),
      value: props.institution.email,
      href: `mailto:${props.institution.email}`,
    });
  }

  if (props.institution.working_hours) {
    items.push({
      icon: IFluentClock24Regular,
      label: $t('Darbo laikas'),
      value: String(props.institution.working_hours),
    });
  }

  if (props.institution.website) {
    items.push({
      icon: IFluentGlobe24Regular,
      label: $t('Svetainė'),
      value: extractDomain(props.institution.website),
      href: props.institution.website,
      external: true,
    });
  }

  if (props.institution.facebook_url) {
    items.push({
      icon: ISimpleIconsFacebook,
      label: 'Facebook',
      value: extractSocialTag(props.institution.facebook_url),
      href: props.institution.facebook_url,
      external: true,
    });
  }

  if (props.institution.instagram_url) {
    items.push({
      icon: ISimpleIconsInstagram,
      label: 'Instagram',
      value: extractSocialTag(props.institution.instagram_url, '@'),
      href: props.institution.instagram_url,
      external: true,
    });
  }

  return items;
});

const detailColumns = computed<RuledGridColumns>(() => {
  const count = availableDetails.value.length;
  // Four fit one row; five or more wrap at three so the rows stay balanced.
  const wideColumns = (count === 4 ? 4 : Math.max(1, Math.min(count, 3))) as RuledGridColumns['base'];
  return { base: 1, sm: count <= 1 ? 1 : 2, lg: wideColumns };
});

const hasAnyContacts = computed(() => props.contacts.length > 0);

const getVoteAlignment = (meeting: App.Entities.Meeting & { outcome_summary?: { vote_alignment_status: string } }): 'aligned' | 'mixed' | 'misaligned' | 'no_data' => {
  switch (meeting.outcome_summary?.vote_alignment_status) {
    case 'all_match':
      return 'aligned';
    case 'all_mismatch':
      return 'misaligned';
    case 'mixed':
      return 'mixed';
    default:
      return 'no_data';
  }
};
</script>
