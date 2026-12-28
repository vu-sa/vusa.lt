<template>
  <article
    class="group relative flex min-w-0 flex-col gap-4 u-panel p-4 transition-colors duration-200 hover:border-brand sm:p-5"
    data-slot="student-rep-institution-card"
  >
    <InstitutionCardHeading
      size="sm"
      :heading-tag
      :eyebrow
      :href="url"
      :title="String(institution.name || '')"
    />

    <ul
      v-if="representatives.length > 0"
      class="flex flex-col gap-2.5"
      :aria-label="hasRepresentatives ? $t('Atstovai') : $t('Nariai')"
    >
      <li
        v-for="person in shownRepresentatives"
        :key="person.id"
        class="flex min-w-0 items-center gap-3"
      >
        <span class="size-9 shrink-0 overflow-hidden bg-secondary">
          <img
            v-if="person.photo"
            :src="person.photo"
            alt=""
            class="size-full object-cover"
            :style="{ objectPosition: person.focalPoint }"
            loading="lazy"
          />
          <span
            v-else
            class="flex size-full items-center justify-center text-xs font-bold text-muted-foreground"
            aria-hidden="true"
          >
            {{ initials(person.name) || '?' }}
          </span>
        </span>
        <span class="min-w-0 flex-1 leading-snug">
          <span class="block truncate text-sm text-foreground">{{ person.name }}</span>
          <a
            v-if="person.email"
            :href="`mailto:${person.email}`"
            class="relative z-10 block w-fit max-w-full truncate text-xs text-muted-foreground transition-colors hover:text-brand"
          >
            {{ person.email }}
          </a>
        </span>
      </li>
    </ul>

    <p v-else class="text-sm text-muted-foreground">
      {{ $t('Šiuo metu kontaktų nėra') }}
    </p>

    <p v-if="hiddenCount > 0" class="text-xs text-muted-foreground">
      {{
        $tChoice(
          hasRepresentatives ? 'search.more_representatives' : 'search.more_members',
          hiddenCount,
        )
      }}
    </p>
  </article>
</template>

<script setup lang="ts">
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { InstitutionScope } from '@/Types/enums';
import { initials } from '@/Utils/String';

import InstitutionCardHeading from './InstitutionCardHeading.vue';
import { type InstitutionCardData, useInstitutionCard } from './useInstitutionCard';

/** A search hit flattens every current holder into `contacts`; a page sends `representatives` from PublicContactPresenter. */
interface ContactHit {
  id: string;
  name: string;
  email?: string | null;
  profile_photo_path?: string | null;
  profile_photo_focal_point?: string | null;
  additional_photo?: string | null;
  additional_photo_focal_point?: string | null;
}

interface PublicRepresentative {
  id: string;
  name: string;
  email: string | null;
  photo: string | null;
  focal_point: string | null;
}

interface Representative {
  id: string;
  name: string;
  email: string | null;
  photo: string | null;
  focalPoint: string;
}

/** The page's own row, `ContactDirectoryPresenter::representativeBodies()`. */
export interface RepresentativeBody {
  id: string;
  name: string;
  alias: string | null;
  governance_scope: `${InstitutionScope}`;
  tenant: { id: number; alias: string; shortname: string; type: string | null } | null;
  representatives: PublicRepresentative[];
}

const SHOWN_REPRESENTATIVES = 3;

const props = defineProps<{
  institution:
    | (InstitutionCardData & { contacts?: ContactHit[]; representatives?: PublicRepresentative[] })
    | App.Entities.Institution;
  /** Students are represented only in VU bodies; everywhere else these are the body's members. */
  scope?: `${InstitutionScope}`;
  href?: string | null;
  /** Types the page already names; left out of the card's label. */
  omitTypeSlugs?: string[];
  headingTag?: 'h2' | 'h3';
}>();

const { url, eyebrow } = useInstitutionCard(
  () => props.institution as InstitutionCardData,
  () => props.href,
  () => props.omitTypeSlugs,
);

const hasRepresentatives = computed(() => props.scope === InstitutionScope.University);

const representatives = computed<Representative[]>(() => {
  const { contacts, representatives: pageRepresentatives } = props.institution as {
    contacts?: ContactHit[];
    representatives?: PublicRepresentative[];
  };

  const people: Representative[] = contacts?.length
    ? contacts.map((contact) => ({
        id: String(contact.id),
        name: contact.name,
        email: contact.email ?? null,
        photo: contact.additional_photo || contact.profile_photo_path || null,
        focalPoint:
          contact.additional_photo_focal_point || contact.profile_photo_focal_point || '50% 30%',
      }))
    : (pageRepresentatives ?? []).map((person) => ({
        id: person.id,
        name: person.name,
        email: person.email,
        photo: person.photo,
        focalPoint: person.focal_point || '50% 30%',
      }));

  // One person can hold several duties in the same institution.
  return people.filter(
    (person, index) => people.findIndex((other) => other.id === person.id) === index,
  );
});

const shownRepresentatives = computed(() => representatives.value.slice(0, SHOWN_REPRESENTATIVES));
const hiddenCount = computed(() =>
  Math.max(0, representatives.value.length - SHOWN_REPRESENTATIVES),
);
</script>
