<template>
  <div class="student-reps-page">
    <PageTitleBand
      :eyebrow="page.props.tenant?.shortname"
      :title="$t(pageTitle)"
      :lead="pageDescription || undefined"
    >
      <template #breadcrumbs>
        <PublicBreadcrumbs variant="inline" />
      </template>
      <template v-if="tabs.length > 1" #tabs>
        <LinkTabs :tabs :active="activeTab" :label="$t('Kontaktai')" :rule="false" />
      </template>
    </PageTitleBand>

    <section class="mx-auto max-w-7xl px-5 py-8 sm:px-6 sm:py-10 lg:px-8">
      <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center" data-nosnippet>
        <PublicSearchInput v-model="search" :placeholder="$t('Vardas arba institucija...')" />
        <NativeSelect
          class="sm:w-72 sm:shrink-0"
          :aria-label="$t('Padalinys')"
          :model-value="unit ?? ALL_UNITS"
          :options="unitOptions"
          @update:model-value="chooseUnit(String($event))"
        />
      </div>

      <div v-if="shownTypes.length > 0" class="mt-8 space-y-12 sm:mt-10">
        <RepresentativeTypeSection
          v-for="type in severalBodies"
          :key="type.id"
          :title="onlyPageType ? undefined : $t(type.title)"
          :bodies="type.institutions"
          :limit="onlyPageType ? 24 : 6"
          :show-all="search !== ''"
          :omit-type-slugs="
            [type.slug, categoryType?.slug].filter((slug) => typeof slug === 'string')
          "
        />
        <RepresentativeTypeSection
          v-if="singleBodies.length > 0"
          :title="severalBodies.length > 0 ? $t('Kitos institucijos') : undefined"
          :bodies="singleBodies"
          :limit="24"
          :show-all="search !== ''"
        />
      </div>

      <PublicEmptyState
        v-else
        class="mt-8"
        :title="$t('Rezultatų nerasta')"
        :description="search ? $t('Pabandykite pakeisti paieškos užklausą.') : undefined"
      >
        <template #icon>
          <IFluentPeople16Regular aria-hidden="true" />
        </template>
        <template v-if="search || unit" #default>
          <Button v-if="search" voice="brand" variant="outline" size="sm" @click="search = ''">
            {{ $t('common.clear_search') }}
          </Button>
          <Button v-else voice="brand" variant="outline" size="sm" @click="chooseUnit(ALL_UNITS)">
            {{ $t('Visi padaliniai') }}
          </Button>
        </template>
      </PublicEmptyState>
    </section>
  </div>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';
import IFluentPeople16Regular from '~icons/fluent/people-16-regular';

import { TypeIcon } from '@/Components/icons';
import {
  LinkTabs,
  type LinkTab,
  PageTitleBand,
  PublicEmptyState,
  PublicSearchInput,
} from '@/Components/Public/Base';
import RepresentativeTypeSection from '@/Components/Public/Institutions/RepresentativeTypeSection.vue';
import type { RepresentativeBody } from '@/Components/Public/Institutions/StudentRepInstitutionCard.vue';
import { toPlainText } from '@/Components/Public/Institutions/useInstitutionCard';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import { Button } from '@/Components/ui/button';
import { NativeSelect } from '@/Components/ui/native-select';
import { usePageBreadcrumbs, BreadcrumbHelpers } from '@/Composables/useBreadcrumbsUnified';
import { useTenantOptions } from '@/Composables/useTenantOptions';

/** `ShowRepresentativeBodiesRequest::ALL_UNITS` */
const ALL_UNITS = 'visi';

const props = defineProps<{
  types: Array<{
    id: number;
    slug: string | null;
    title: string;
    institutions: RepresentativeBody[];
  }>;
  categoryType: { id: number; slug: string; title: string; description: string | null } | null;
  /** Alias of the unit whose bodies are listed; null for every unit. */
  unit: string | null;
  tabs: LinkTab[];
  activeTab: string;
}>();

const page = usePage();
const search = ref('');

const pageTitle = computed(() => props.categoryType?.title ?? 'Studentų atstovai');

// A category without its own text gets no lead rather than the overview's sentence.
const pageDescription = computed(() => {
  if (!props.categoryType) {
    return $t('Susipažinkite su studentų atstovais įvairiose VU institucijose ir darbo grupėse.');
  }

  return toPlainText(props.categoryType.description);
});

usePageBreadcrumbs(
  () =>
    BreadcrumbHelpers.publicContent([
      BreadcrumbHelpers.createRouteBreadcrumb(
        $t('Kontaktai'),
        'contacts',
        { subdomain: 'www', lang: page.props.app?.locale ?? 'lt' },
        IFluentPeople16Regular,
      ),
      BreadcrumbHelpers.createBreadcrumbItem($t(pageTitle.value), undefined, TypeIcon),
    ]),
  { placement: 'band' },
);

const { options: tenantOptions } = useTenantOptions();
const unitOptions = computed(() => [
  { value: ALL_UNITS, label: $t('Visi padaliniai') },
  ...tenantOptions.value.map(({ key, label }) => ({ value: key, label })),
]);

function chooseUnit(alias: string): void {
  const url = new URL(window.location.href);
  url.searchParams.delete('all');
  url.searchParams.set('padalinys', alias);

  router.visit(url.toString(), {
    only: ['types', 'unit'],
    preserveState: true,
    preserveScroll: true,
  });
}

const matches = (body: RepresentativeBody, query: string) =>
  [body.name, ...body.representatives.map((person) => person.name)].some((text) =>
    text.toLowerCase().includes(query),
  );

const shownTypes = computed(() => {
  const query = search.value.trim().toLowerCase();

  return props.types
    .map((type) => ({
      ...type,
      institutions: query
        ? type.institutions.filter((body) => matches(body, query))
        : type.institutions,
    }))
    .filter((type) => type.institutions.length > 0)
    .sort((a, b) => b.institutions.length - a.institutions.length);
});

// The page title already names a category's only type.
const onlyPageType = computed(() => props.categoryType !== null && props.types.length === 1);

const severalBodies = computed(() =>
  shownTypes.value.filter((type) => onlyPageType.value || type.institutions.length > 1),
);
const singleBodies = computed(() =>
  onlyPageType.value
    ? []
    : shownTypes.value
        .filter((type) => type.institutions.length === 1)
        .flatMap((type) => type.institutions),
);
</script>
