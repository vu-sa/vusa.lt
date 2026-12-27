<template>
  <div class="contacts-category-page">
    <PageTitleBand
      :eyebrow="page.props.tenant?.shortname"
      :title="typeTitle"
      :lead="typeDescription || undefined"
    >
      <template #breadcrumbs>
        <PublicBreadcrumbs variant="inline" />
      </template>

      <template v-if="tabs.length > 1" #tabs>
        <LinkTabs :tabs :active="activeTab" :label="$t('Kontaktai')" :rule="false" />
      </template>
    </PageTitleBand>

    <!-- Main Content -->
    <section class="mx-auto max-w-7xl px-5 py-8 sm:px-6 sm:py-12 lg:px-8">
      <ul v-if="institutions.length > 0" class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
        <li v-for="institution in institutions" :key="institution.id">
          <NewInstitutionCard
            :institution
            :omit-type-slugs="[type.slug]"
            heading-tag="h2"
          />
        </li>
      </ul>

      <PublicEmptyState
        v-else
        :title="$t('No contacts available')"
        :description="$t('There are currently no contacts available for this category.')"
      >
        <template #icon>
          <IFluentPeople16Regular aria-hidden="true" />
        </template>
      </PublicEmptyState>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';

import { LinkTabs, type LinkTab, PageTitleBand, PublicEmptyState } from '@/Components/Public/Base';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import NewInstitutionCard from '@/Components/Public/Institutions/NewInstitutionCard.vue';
import { toPlainText } from '@/Components/Public/Institutions/useInstitutionCard';
import { usePageBreadcrumbs, BreadcrumbHelpers } from '@/Composables/useBreadcrumbsUnified';
import { TypeIcon } from '@/Components/icons';

import IFluentPeople16Regular from '~icons/fluent/people-16-regular';

const props = defineProps<{
  institutions: App.Entities.Institution[];
  type: App.Entities.InstitutionType;
  tabs: LinkTab[];
  activeTab: string;
}>();

const page = usePage();

// Title & description helpers
const typeTitle = computed(() => {
  if (!props.type) return '';
  if (typeof props.type.title === 'string') {
    return $t(props.type.title);
  }
  const locale = (page.props.app as { locale?: string } | undefined)?.locale || 'lt';
  const localized = (props.type.title as Record<string, string> | undefined)?.[locale];
  return localized || Object.values((props.type.title as Record<string, string> | undefined) || {})[0] || props.type.slug;
});

// Stored as rich HTML; the lead and meta description need one plain paragraph.
const typeDescription = computed(() => {
  const description = props.type?.description;
  if (!description) {
    return props.type?.slug === 'pkp' ? $t('Susipažinkite su VU SA programomis, klubais ir projektais.') : '';
  }
  if (typeof description === 'string') {
    return toPlainText(description) ?? '';
  }
  const locale = (page.props.app as { locale?: string } | undefined)?.locale || 'lt';
  const translations = description as Record<string, string>;
  return toPlainText(translations[locale] || Object.values(translations)[0]) ?? '';
});

// Breadcrumbs with band placement
usePageBreadcrumbs(
  () => {
    const locale = (page.props.app as { locale?: string } | undefined)?.locale || 'lt';
    return BreadcrumbHelpers.publicContent([
      BreadcrumbHelpers.createRouteBreadcrumb(
        $t('Kontaktai'),
        'contacts',
        {
          subdomain: 'www',
          lang: locale,
        },
        IFluentPeople16Regular,
      ),
      BreadcrumbHelpers.createBreadcrumbItem(
        typeTitle.value,
        undefined,
        TypeIcon,
      ),
    ]);
  },
  { placement: 'band' },
);
</script>
