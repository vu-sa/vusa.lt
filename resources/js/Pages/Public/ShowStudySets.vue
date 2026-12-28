<template>
  <div class="study-sets-page">
    <PageTitleBand
      :eyebrow="$t('Studijos')"
      :title="$t('studySets.page_title')"
      :lead="$t('studySets.page_description')"
    >
      <template #breadcrumbs>
        <PublicBreadcrumbs variant="inline" />
      </template>
    </PageTitleBand>

    <section class="mx-auto max-w-7xl px-5 py-8 sm:px-6 sm:py-12 lg:px-8">
      <PublicEmptyState
        v-if="allSets.length === 0"
        :title="$t('studySets.no_sets')"
        :description="$t('studySets.no_sets_description')"
      >
        <template #icon>
          <IFluentDocumentDismiss24Regular />
        </template>
      </PublicEmptyState>

      <template v-else>
        <div class="space-y-4" data-nosnippet>
          <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <PublicSearchInput
              v-model="searchQuery"
              :placeholder="$t('studySets.search_placeholder')"
            />
            <div class="flex flex-wrap items-center gap-2.5">
              <PublicFilterPopover
                :label="$t('Padalinys')"
                :options="tenantOptions"
                :selected="selectedTenants"
                trigger-class="h-11 px-3"
                @toggle="selectedTenants = toggled(selectedTenants, $event)"
                @clear="selectedTenants = []"
              />
              <PublicFilterPopover
                :label="$t('studySets.semester')"
                :options="semesterOptions"
                :selected="selectedSemesters"
                trigger-class="h-11 px-3"
                @toggle="selectedSemesters = toggled(selectedSemesters, $event)"
                @clear="selectedSemesters = []"
              />
            </div>
          </div>

          <div
            class="flex min-h-9 flex-wrap items-center justify-between gap-3 border-t border-border/40 pt-2.5"
          >
            <ActiveFilterChips
              class="flex-wrap"
              :chips="activeChips"
              :label="$t('common.active_filters')"
              @remove="(id) => activeChips.find((chip) => chip.id === id)?.remove()"
              @clear="clearFilters"
            >
              <template #remove-icon>
                <IFluentDismiss16Regular aria-hidden="true" />
              </template>
            </ActiveFilterChips>
            <p
              class="shrink-0 text-xs tracking-wider text-muted-foreground uppercase"
              role="status"
            >
              {{ $t('studySets.found', { count: String(filteredSets.length) }) }}
            </p>
          </div>
        </div>

        <PublicEmptyState
          v-if="filteredSets.length === 0"
          class="mt-8"
          :title="$t('studySets.no_results')"
          :description="$t('studySets.no_results_description')"
        >
          <template #icon>
            <IFluentSearch24Regular />
          </template>
          <Button voice="brand" variant="outline" size="sm" @click="clearAll">
            {{ $t('Išvalyti visus') }}
          </Button>
        </PublicEmptyState>

        <div v-else class="mt-8 space-y-12">
          <section
            v-for="group in groups"
            :key="group.id"
            :aria-labelledby="`study-sets-${group.id}`"
          >
            <EyebrowLabel :id="`study-sets-${group.id}`" as="h2" class="mb-3">
              {{ group.label }}
            </EyebrowLabel>

            <HairlineList as="ul">
              <li v-for="set in group.sets" :key="set.id" data-slot="study-set">
                <h3>
                  <button
                    type="button"
                    class="group -mx-4 flex w-[calc(100%+2rem)] items-center gap-4 px-4 py-5 text-left transition-colors hover:bg-foreground/[0.05] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
                    :aria-expanded="isOpen(set)"
                    :aria-controls="`study-set-${set.id}`"
                    @click="openSets[set.id] = !isOpen(set)"
                  >
                    <span class="min-w-0 flex-1">
                      <span
                        :class="[
                          'block leading-snug font-bold text-pretty transition-colors group-hover:text-brand',
                          isOpen(set) ? 'text-brand' : 'text-foreground',
                        ]"
                      >
                        {{ set.name }}
                      </span>
                      <span
                        class="mt-1 block text-sm font-normal text-muted-foreground tabular-nums"
                      >
                        {{ courseCount(set) }} · {{ credits(set.total_credits) }}
                      </span>
                    </span>
                    <IFluentChevronDown20Regular
                      :class="[
                        'size-5 shrink-0 text-muted-foreground transition-transform duration-200 group-hover:text-brand',
                        isOpen(set) && 'rotate-180',
                      ]"
                      aria-hidden="true"
                    />
                  </button>
                </h3>

                <div
                  v-if="isOpen(set)"
                  :id="`study-set-${set.id}`"
                  class="mb-6 border-l-2 border-brand pb-1 pl-4 sm:pl-6"
                >
                  <p
                    v-if="set.description"
                    class="max-w-2xl pb-3 text-sm leading-relaxed text-muted-foreground"
                  >
                    {{ set.description }}
                  </p>

                  <ul class="divide-y divide-border">
                    <li
                      v-for="course in visibleCourses(set)"
                      :key="course.id"
                      class="py-3"
                      data-slot="study-set-course"
                    >
                      <div class="flex items-center justify-between gap-4">
                        <div class="min-w-0">
                          <p class="font-medium text-pretty text-foreground">
                            {{ course.name }}
                          </p>
                          <p class="mt-0.5 text-sm text-muted-foreground tabular-nums">
                            {{ semesterLabel(course.semester) }} · {{ credits(course.credits) }}
                          </p>
                        </div>
                        <Button
                          v-if="course.reviews.length > 0"
                          voice="sentence"
                          variant="outline"
                          size="sm"
                          class="shrink-0"
                          :aria-expanded="!!openReviews[course.id]"
                          :aria-controls="`course-${course.id}-reviews`"
                          @click="openReviews[course.id] = !openReviews[course.id]"
                        >
                          <IFluentComment20Regular class="size-4" aria-hidden="true" />
                          <span class="max-sm:sr-only">{{ $t('studySets.reviews') }}</span>
                          <span class="tabular-nums">{{ course.reviews.length }}</span>
                        </Button>
                      </div>

                      <ul
                        v-if="openReviews[course.id]"
                        :id="`course-${course.id}-reviews`"
                        class="mt-3 space-y-2.5"
                      >
                        <li
                          v-for="review in course.reviews"
                          :key="review.id"
                          class="bg-secondary/50 p-4"
                        >
                          <p class="text-sm font-bold text-foreground">
                            {{ review.lecturer }}
                          </p>
                          <p class="mt-1 text-sm leading-relaxed text-muted-foreground">
                            {{ review.comment }}
                          </p>
                        </li>
                      </ul>
                    </li>
                  </ul>

                  <p class="pt-2 text-xs text-muted-foreground">
                    {{ $t('studySets.updated', { date: set.updated_at }) }}
                  </p>
                </div>
              </li>
            </HairlineList>
          </section>
        </div>
      </template>
    </section>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';
import IFluentChevronDown20Regular from '~icons/fluent/chevron-down-20-regular';
import IFluentComment20Regular from '~icons/fluent/comment-20-regular';
import IFluentDismiss16Regular from '~icons/fluent/dismiss-16-regular';
import IFluentDocument16Regular from '~icons/fluent/document-16-regular';
import IFluentDocumentDismiss24Regular from '~icons/fluent/document-dismiss-24-regular';
import IFluentSearch24Regular from '~icons/fluent/search-24-regular';

import {
  EyebrowLabel,
  HairlineList,
  PageTitleBand,
  PublicEmptyState,
  PublicFilterPopover,
  PublicSearchInput,
  type FilterOption,
} from '@/Components/Public/Base';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import ActiveFilterChips from '@/Components/Shared/ActiveFilterChips.vue';
import { Button } from '@/Components/ui/button';
import {
  usePageBreadcrumbs,
  BreadcrumbHelpers,
  createBreadcrumbItem,
} from '@/Composables/useBreadcrumbsUnified';
import { TenantType } from '@/Types/enums';
import { formatVuFacultyShortname } from '@/Utils/Tenant';

interface ReviewData {
  id: string;
  lecturer: string;
  comment: string;
}

interface CourseData {
  id: string;
  name: string;
  semester: string;
  credits: number;
  reviews: ReviewData[];
}

interface StudySetData {
  id: string;
  name: string;
  description: string | null;
  total_credits: number;
  updated_at: string;
  courses: CourseData[];
}

interface TenantData {
  id: number;
  shortname: string;
  alias: string;
  shortname_vu: string;
}

const props = defineProps<{
  tenants: TenantData[];
  studySetsByTenant: Record<string, StudySetData[]>;
}>();

usePageBreadcrumbs(
  () => {
    return BreadcrumbHelpers.publicContent([
      createBreadcrumbItem($t('studySets.page_title'), undefined, IFluentDocument16Regular),
    ]);
  },
  { placement: 'band' },
);

const page = usePage();

/** The unit's own subdomain wins over a `?faculty=` carried along by the unit switcher. */
function initialTenants(): string[] {
  const { tenant } = page.props;
  const current =
    tenant?.type === TenantType.Padalinys
      ? props.tenants.find(({ alias }) => alias === tenant.alias)
      : undefined;
  if (current) return [String(current.id)];

  const requested = new URLSearchParams(window.location.search).get('faculty')?.split(',') ?? [];
  return requested.filter((id) =>
    props.tenants.some(({ id: tenantId }) => String(tenantId) === id),
  );
}

const searchQuery = ref('');
const selectedTenants = ref(initialTenants());
const selectedSemesters = ref<string[]>([]);
const openSets = ref<Record<string, boolean>>({});
const openReviews = ref<Record<string, boolean>>({});

const query = computed(() => searchQuery.value.toLowerCase().trim());

const toggled = (values: string[], value: string): string[] =>
  values.includes(value) ? values.filter((item) => item !== value) : [...values, value];

const setsOf = (tenantId: number | string): StudySetData[] =>
  props.studySetsByTenant[String(tenantId)] ?? [];
const allSets = computed(() => Object.values(props.studySetsByTenant).flat());

const tenantOptions = computed<FilterOption[]>(() =>
  props.tenants
    .filter(({ id }) => setsOf(id).length > 0 || selectedTenants.value.includes(String(id)))
    .map((tenant) => ({
      value: String(tenant.id),
      label: formatVuFacultyShortname(tenant),
      count: setsOf(tenant.id).length,
    })),
);

const semesterLabel = (semester: string): string =>
  semester === 'autumn' ? $t('studySets.autumn') : $t('studySets.spring');

const semesterOptions = computed<FilterOption[]>(() =>
  ['autumn', 'spring'].map((semester) => ({
    value: semester,
    label: semesterLabel(semester),
    count: allSets.value.filter((set) => set.courses.some((course) => course.semester === semester))
      .length,
  })),
);

const visibleCourses = (set: StudySetData): CourseData[] =>
  selectedSemesters.value.length === 0
    ? set.courses
    : set.courses.filter((course) => selectedSemesters.value.includes(course.semester));

function matches(set: StudySetData): boolean {
  if (selectedSemesters.value.length > 0 && visibleCourses(set).length === 0) return false;

  return (
    !query.value ||
    [set.name, set.description ?? '', ...set.courses.map((course) => course.name)].some((text) =>
      text.toLowerCase().includes(query.value),
    )
  );
}

const groups = computed(() =>
  props.tenants
    .filter(
      ({ id }) => selectedTenants.value.length === 0 || selectedTenants.value.includes(String(id)),
    )
    .map((tenant) => ({
      id: tenant.id,
      label: formatVuFacultyShortname(tenant),
      sets: setsOf(tenant.id).filter(matches),
    }))
    .filter(({ sets }) => sets.length > 0),
);

const filteredSets = computed(() => groups.value.flatMap(({ sets }) => sets));

/** A search or a semester is about courses, so the matching sets open until the reader closes them. */
const isOpen = (set: StudySetData): boolean =>
  openSets.value[set.id] ?? (query.value !== '' || selectedSemesters.value.length > 0);

const credits = (count: number): string => `${count} ${$tChoice('studySets.credits', count)}`;
const courseCount = (set: StudySetData): string =>
  $tChoice('studySets.course_count', set.courses.length, { count: String(set.courses.length) });

const activeChips = computed(() => [
  ...tenantOptions.value
    .filter(({ value }) => selectedTenants.value.includes(value))
    .map(({ value, label }) => ({
      id: `tenant-${value}`,
      label,
      remove: () => {
        selectedTenants.value = toggled(selectedTenants.value, value);
      },
    })),
  ...selectedSemesters.value.map((semester) => ({
    id: `semester-${semester}`,
    label: semesterLabel(semester),
    remove: () => {
      selectedSemesters.value = toggled(selectedSemesters.value, semester);
    },
  })),
]);

function clearFilters(): void {
  selectedTenants.value = [];
  selectedSemesters.value = [];
}

function clearAll(): void {
  searchQuery.value = '';
  clearFilters();
}

watch([query, selectedSemesters], () => {
  openSets.value = {};
});

watch(selectedTenants, (ids) => {
  const url = new URL(window.location.href);
  if (ids.length > 0) url.searchParams.set('faculty', ids.join(','));
  else url.searchParams.delete('faculty');

  window.history.replaceState(window.history.state, '', url.toString());
});
</script>
