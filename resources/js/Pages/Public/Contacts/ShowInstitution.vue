<template>
  <div class="institution-page">
    <section class="border-b border-border">
      <div
        :class="[
          'mx-auto max-w-7xl px-5 pt-10 sm:px-6 sm:pt-12 lg:px-8',
          dutyTypeTabs?.length ? '' : 'pb-10 sm:pb-12',
        ]"
      >
        <PublicBreadcrumbs class="mb-6" />

        <div :class="institution.image_url && 'grid gap-8 lg:grid-cols-[1.1fr_0.9fr] lg:gap-14'">
          <div class="min-w-0">
            <DisplayHeading
              as="h1"
              :size="String(institution.name).length > 52 ? 'sm' : 'lg'"
              :eyebrow="institution.tenant?.shortname ?? $t('Kontaktai')"
              :title="String(institution.name)"
            />
            <ExpandableDescription
              v-if="institution.description"
              :html="String(institution.description)"
              class="mt-6 max-w-3xl pl-5.5 sm:pl-6.5"
            />
          </div>

          <div
            v-if="institution.image_url"
            class="aspect-[3/2] self-start overflow-hidden border border-border bg-secondary"
          >
            <MediaImage
              :image="institution.image_media"
              sizes="(min-width: 1280px) 518px, (min-width: 1024px) 45vw, calc(100vw - 48px)"
              :src="institution.image_url"
              :alt="institution.name"
              class="size-full object-cover"
              :style="{ objectPosition: institution.image_focal_point ?? '50% 30%' }"
            />
          </div>
        </div>

        <dl
          v-if="availableDetails.length > 0"
          class="mt-10 grid grid-cols-[repeat(auto-fill,minmax(min(100%,15rem),1fr))] gap-x-8 gap-y-5"
          data-slot="institution-details"
        >
          <div
            v-for="item in availableDetails"
            :key="item.label"
            class="relative min-w-0 pl-8 leading-snug"
          >
            <dt class="text-xs text-muted-foreground">
              <component
                :is="item.icon"
                class="absolute top-0.5 left-0 size-5 text-brand"
                aria-hidden="true"
              />
              {{ item.label }}
            </dt>
            <dd>
              <a
                v-if="item.href"
                :href="safeHref(item.href)"
                :target="item.external ? '_blank' : undefined"
                :rel="item.external ? 'noopener noreferrer' : undefined"
                class="mt-0.5 block font-bold break-words text-foreground transition-colors hover:text-brand"
              >
                {{ item.value }}
              </a>
              <p v-else class="mt-0.5 font-bold break-words text-foreground">
                {{ item.value }}
              </p>
            </dd>
          </div>
        </dl>

        <LinkTabs
          v-if="dutyTypeTabs && dutyTypeTabs.length > 1"
          class="mt-8"
          :tabs="dutyTypeTabs.map(({ slug, label, href }) => ({ key: slug, label, href }))"
          :active="activeDutyTypeTab ?? 'all'"
          :label="$t('Kontaktai')"
          :rule="false"
          preserve-scroll
        />
      </div>
    </section>

    <!-- Contacts -->
    <section class="mx-auto max-w-7xl px-5 py-10 sm:px-6 sm:py-14 lg:px-8">
      <div>
        <SectionHeading :title="$t('Kontaktai')" class="mb-6">
          <template v-if="board || showLanguageFilter" #trailing>
            <SmartLink
              v-if="board"
              :href="board.url"
              class="inline-flex items-center gap-1.5 font-bold text-brand transition-colors hover:text-foreground"
            >
              {{ $t('Valdybos puslapis') }}
              <IFluentArrowRight16Regular class="size-4" />
            </SmartLink>
            <div
              v-if="showLanguageFilter"
              role="group"
              :aria-label="$t('Kuravimo kalba')"
              data-testid="contact-language-filter"
              class="flex flex-wrap gap-2"
            >
              <button
                v-for="option in languageOptions"
                :key="option.value"
                type="button"
                :aria-pressed="contactLanguage === option.value"
                :class="
                  controlVariants({
                    size: 'sm',
                    voice: 'sentence',
                    active: contactLanguage === option.value,
                  })
                "
                @click="contactLanguage = option.value"
              >
                <LocaleFlag v-if="option.value === 'en'" locale="en" />
                {{ option.label }}
              </button>
            </div>
          </template>
        </SectionHeading>

        <!-- Empty state -->
        <EmptyContactsState v-if="!hasAnyContacts" :student-rep-form-info />

        <div v-if="shownSections.length > 0" data-testid="curator-sections">
          <section
            v-for="section in shownSections"
            :key="section.key"
            :class="[SECTION_ROW_CLASS, 'border-t border-border py-6 first:border-t-0 first:pt-0']"
          >
            <div>
              <h3 class="text-lg leading-tight font-bold text-foreground">
                {{ sectionTitle(section) }}
              </h3>
              <p
                v-if="section.kind === 'program' && studyLevelLabel(section.degree)"
                class="mt-1 text-sm text-muted-foreground"
              >
                {{ studyLevelLabel(section.degree) }}
              </p>
            </div>
            <ul class="grid content-start gap-4 sm:grid-cols-2 xl:grid-cols-3">
              <li v-for="person in section.people" :key="person.contact.id">
                <ContactCard
                  :contact="person.contact"
                  :duties="(person.contact.duties ?? []) as ContactDuty[]"
                  :section
                  :section-note="person.note ?? null"
                  mentoring
                />
              </li>
            </ul>
          </section>
        </div>

        <ul v-else-if="contacts.length > 0" :class="contactGridClass">
          <li v-for="contact in shownContacts" :key="contact.id">
            <ContactCard
              :contact
              :duties="(contact.duties ?? []) as ContactDuty[]"
              :compact="smallCards"
              :mentoring="onCuratorsTab"
            />
          </li>
        </ul>

        <section
          v-if="curatorLeads?.length"
          data-testid="curator-leads"
          :class="[SECTION_ROW_CLASS, contacts.length > 0 && 'mt-6 border-t border-border pt-8']"
        >
          <h3 class="text-lg leading-tight font-bold text-foreground">
            {{ $t('contacts.curator_leads') }}
          </h3>
          <ul class="grid grid-cols-1 content-start gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <li v-for="lead in curatorLeads" :key="lead.id">
              <ContactCard
                :contact="lead"
                :duties="(lead.duties ?? []) as ContactDuty[]"
                :section="LEADS_SECTION"
              />
            </li>
          </ul>
        </section>
      </div>
    </section>

    <InstitutionMeetings v-if="meetingYears.length > 0" :years="meetingYears" />
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';
import IFluentArrowRight16Regular from '~icons/fluent/arrow-right-16-regular';
import IFluentCall24Regular from '~icons/fluent/call-24-regular';
import IFluentClock24Regular from '~icons/fluent/clock-24-regular';
import IFluentGlobe24Regular from '~icons/fluent/globe-24-regular';
import IFluentLocation24Regular from '~icons/fluent/location-24-regular';
import IFluentMail24Regular from '~icons/fluent/mail-24-regular';
import ISimpleIconsFacebook from '~icons/simple-icons/facebook';
import ISimpleIconsInstagram from '~icons/simple-icons/instagram';

import MediaImage from '@/Components/Brand/MediaImage.vue';
import { DisplayHeading, LinkTabs, SectionHeading } from '@/Components/Public/Base';
import ContactCard from '@/Components/Public/ContactWithPhoto.vue';
import EmptyContactsState from '@/Components/Public/EmptyContactsState.vue';
import { contactPhoto, type ContactWithPhoto } from '@/Components/Public/Institutions/contactPhoto';
import ExpandableDescription from '@/Components/Public/Institutions/ExpandableDescription.vue';
import InstitutionMeetings, {
  type MeetingYear,
} from '@/Components/Public/Institutions/InstitutionMeetings.vue';
import {
  useContactLanguageFilter,
  type ContactLanguage,
} from '@/Components/Public/Institutions/useContactLanguageFilter';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import SmartLink from '@/Components/Public/SmartLink.vue';
import LocaleFlag from '@/Components/Shared/LocaleFlag.vue';
import { controlVariants } from '@/Components/ui/control';
import { usePageBreadcrumbs, BreadcrumbHelpers } from '@/Composables/useBreadcrumbsUnified';
import type { ContactDuty, CuratorSection } from '@/Types/contacts';
import { safeHref } from '@/Utils/safeHref';
import { MENTORING_LANGUAGES, type MentoringLanguage } from '@/Utils/studyLanguages';
import { publicWholeLevelLabel, studyLevelLabel } from '@/Utils/studyLevels';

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
  meetingYears: MeetingYear[];
  studentRepFormInfo?: StudentRepFormInfo | null;
  dutyTypeTabs?: Array<DutyTypeTab>;
  activeDutyTypeTab?: string;
  /** The board whose people are listed, on the Valdyba tab only. */
  board?: { name: string; url: string } | null;
  /** Curators by study programme, once most of them have one; a person repeats under each of theirs. */
  curatorSections?: CuratorSection[] | null;
  /** Integration coordinators, above the curators they lead whatever language is chosen. */
  curatorLeads?: Array<App.Entities.User & { duties?: Array<ContactDuty> }>;
}>();

const SECTION_ROW_CLASS = 'grid gap-x-10 gap-y-4 lg:grid-cols-[16rem_minmax(0,1fr)]';

const LEADS_SECTION: CuratorSection = {
  key: 'leads',
  kind: 'other',
  name: null,
  degree: null,
  people: [],
};

const onCuratorsTab = computed(() => props.activeDutyTypeTab === 'kuratoriai');

const {
  visible: showLanguageFilter,
  language: contactLanguage,
  filtered: shownContacts,
  sections,
} = useContactLanguageFilter(() => props.contacts, {
  enabled: onCuratorsTab,
  locale: () => $page.props.app.locale,
  sections: () => props.curatorSections,
});

const shownSections = computed(() => {
  const contacts = new Map(props.contacts.map((contact) => [contact.id, contact]));

  return sections.value.map((section) => ({
    ...section,
    people: section.people.flatMap((person) => {
      const contact = contacts.get(person.contact_id);

      return contact ? [{ ...person, contact }] : [];
    }),
  }));
});

const sectionTitle = (section: CuratorSection): string => {
  if (section.kind === 'level') return publicWholeLevelLabel(section.degree ?? '');

  return section.kind === 'program' ? (section.name ?? '') : $t('Kiti kuratoriai');
};

const languageLabel = (language: MentoringLanguage): string => {
  switch (language) {
    case 'lt':
      return $t('contacts.curators');
    case 'en':
      return $t('contacts.mentors');
  }
};

const languageOptions = computed<Array<{ value: ContactLanguage; label: string }>>(() => [
  { value: 'all', label: $t('Visi') },
  ...MENTORING_LANGUAGES.map((value) => ({ value, label: languageLabel(value) })),
]);

// Set breadcrumbs
usePageBreadcrumbs(
  () => {
    const items = [];

    items.push(
      BreadcrumbHelpers.createRouteBreadcrumb('Kontaktai', 'contacts', {
        subdomain: 'www',
        lang: $page.props.app.locale,
      }),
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
  },
  { placement: 'band' },
);

// Large photo cards need several people with photos; one or two, or nobody pictured, read better as rows.
const smallCards = computed(
  () =>
    props.contacts.length <= 2 ||
    !props.contacts.some((contact) => contactPhoto(contact as ContactWithPhoto).url),
);

const contactGridClass = computed(() => [
  'grid grid-cols-1 gap-4 sm:grid-cols-2',
  props.contacts.length > 2 && 'lg:grid-cols-3',
]);

// Extract domain from URL for display
const extractDomain = (url: string): string => {
  try {
    const domain = new URL(url).hostname;
    return domain.replace(/^www\./, '');
  } catch {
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
  } catch {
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

const hasAnyContacts = computed(
  () => props.contacts.length > 0 || Boolean(props.curatorLeads?.length),
);
</script>
